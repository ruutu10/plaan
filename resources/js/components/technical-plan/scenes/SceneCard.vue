<script setup lang="ts">
import { Copy, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import Diamond from '@/components/r10/Diamond.vue';
import R10Input from '@/components/r10/R10Input.vue';
import R10Textarea from '@/components/r10/R10Textarea.vue';
import { t } from '@/lib/i18n';
import { discardAttachment } from '@/lib/technical-plan/attachments';
import { isIntermission } from '@/lib/technical-plan/intermissions';
import { collapseScenes, nextSceneId } from '@/lib/technical-plan/plan';
import { usePlan } from '@/lib/technical-plan/planKey';
import { soundFileStillUsed } from '@/lib/technical-plan/sceneSounds';
import type { Scene } from '@/types/technicalPlan';
import DragHandle from './DragHandle.vue';
import SceneCues from './SceneCues.vue';

/**
 * One scene of the running order: a heading that opens and closes it, its
 * name and description, and the light and sound the technician is asked for.
 * Dragged by its grip, which the running order around it listens to.
 *
 * The scene is looked up on the injected plan by its id rather than handed in,
 * the way `SceneSoundDialog` does it: the card writes to the scene, and the
 * plan is where that write belongs.
 */
const props = defineProps<{
    sceneId: string;
    /** The scene's number, counted over scenes only, intervals left out. */
    num: number;
    /** Whether this is the scene being dragged right now. */
    dragging: boolean;
}>();

defineEmits<{ startDrag: []; endDrag: [] }>();

const plan = usePlan();

const scene = computed<Scene | undefined>(() =>
    plan.scenes.find((candidate) => candidate.id === props.sceneId),
);

/** One-tap light requests, appended to the scene's own text as written. */
const LIGHT_PRESETS = (
    ['blackout', 'general', 'centerSpot', 'dimBlue', 'fadeout'] as const
).map((preset) => t(`technicalPlan.scene.lightPresets.${preset}`));

function appendLight(text: string): void {
    const current = scene.value;

    if (current) {
        current.light = current.light.trim()
            ? `${current.light.trimEnd()}\n${text}`
            : text;
    }
}

function toggle(): void {
    if (scene.value) {
        scene.value.collapsed = !scene.value.collapsed;
    }
}

function duplicate(): void {
    const current = scene.value;

    if (!current) {
        return;
    }

    const index = plan.scenes.indexOf(current);

    const copy: Scene = {
        ...current,
        id: nextSceneId(plan.scenes),
        // The copy keeps the cues, naming the very same stored files. Two
        // scenes sharing one sound is ordinary now — it is what the "pick one
        // you already have" step does — so a duplicated scene need not lose
        // its music. Copied out of the source's array rather than sharing it,
        // or editing one scene's cues would edit the other's.
        sounds: current.sounds.map((sound) => ({
            ...sound,
            file: sound.file ? { ...sound.file } : null,
        })),
        collapsed: false,
    };
    collapseScenes(plan.scenes);
    plan.scenes.splice(index + 1, 0, copy);
}

/**
 * Whether the scene may be deleted: only while it is not the last one the plan
 * has, because a plan describing no scene at all is not a plan the server
 * takes.
 */
function canRemove(): boolean {
    return plan.scenes.filter((entry) => !isIntermission(entry)).length > 1;
}

async function remove(): Promise<void> {
    const current = scene.value;

    if (!current || !canRemove()) {
        return;
    }

    const [removed] = plan.scenes.splice(plan.scenes.indexOf(current), 1);

    // After the splice, so a file another scene still names survives.
    await Promise.all(
        (removed?.sounds ?? [])
            .map((sound) => sound.file?.id)
            .filter((id) => id && !soundFileStillUsed(plan, id))
            .map((id) => discardAttachment(id as string)),
    );
}
</script>

<template>
    <div
        v-if="scene"
        :class="[
            'overflow-hidden rounded-[14px] border border-r10-grey-200 bg-r10-grey-100 transition-opacity',
            dragging ? 'opacity-40' : '',
        ]"
    >
        <div
            class="flex items-center gap-2 bg-r10-navy px-3 py-3 text-white sm:gap-3 sm:px-4"
        >
            <DragHandle
                size="md"
                class="text-r10-navy-300"
                @dragstart="$emit('startDrag')"
                @dragend="$emit('endDrag')"
            />
            <button
                type="button"
                :title="$t('technicalPlan.scene.toggle')"
                class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 border-none bg-transparent p-0 text-left text-white sm:gap-2.5"
                @click="toggle"
            >
                <svg
                    width="12"
                    height="12"
                    viewBox="0 0 12 12"
                    fill="none"
                    class="shrink-0 transition-transform"
                    :style="{
                        transform: scene.collapsed ? 'rotate(-90deg)' : 'none',
                    }"
                >
                    <path
                        d="M2.5 4.5L6 8l3.5-3.5"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
                <Diamond :size="9" />
                <span
                    class="min-w-0 overflow-hidden font-r10-display text-sm font-semibold tracking-[0.03em] text-ellipsis whitespace-nowrap uppercase"
                >
                    {{ num }}:
                    {{
                        scene.name?.trim()
                            ? scene.name
                            : $t('technicalPlan.scene.untitled')
                    }}
                </span>
            </button>
            <div class="ml-auto flex shrink-0 gap-2">
                <button
                    type="button"
                    :title="$t('common.actions.copy')"
                    :aria-label="$t('common.actions.copy')"
                    class="flex cursor-pointer items-center justify-center rounded-full border border-white/20 bg-white/10 p-1.5 text-white transition hover:border-r10-orange hover:text-r10-orange"
                    @click="duplicate"
                >
                    <Copy class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    :title="$t('common.actions.delete')"
                    :aria-label="$t('common.actions.delete')"
                    :class="[
                        'flex items-center justify-center rounded-full border border-white/20 bg-white/10 p-1.5 text-white transition',
                        canRemove()
                            ? 'cursor-pointer hover:border-r10-error hover:text-r10-error'
                            : 'pointer-events-none opacity-35',
                    ]"
                    @click="remove"
                >
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </div>

        <div v-if="!scene.collapsed" class="flex flex-col gap-4 bg-white p-4">
            <div class="flex flex-col gap-2">
                <R10Input
                    v-model="scene.name"
                    :label="$t('common.fields.name')"
                    data-test="scene-name"
                    :placeholder="$t('technicalPlan.scene.namePlaceholder')"
                />
                <R10Textarea
                    v-model="scene.notes"
                    :label="$t('formats.fields.description')"
                    placeholder=""
                />
                <p class="text-xs text-r10-grey-500">
                    {{ $t('technicalPlan.scene.notesHint') }}
                </p>
            </div>
            <div class="grid grid-cols-1 gap-4">
                <div class="flex flex-col gap-2">
                    <R10Textarea
                        v-model="scene.light"
                        :label="$t('technicalPlan.document.columns.light')"
                        :placeholder="
                            $t('technicalPlan.scene.lightPlaceholder')
                        "
                    />
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="preset in LIGHT_PRESETS"
                            :key="preset"
                            type="button"
                            class="cursor-pointer rounded-full border border-r10-grey-200 bg-r10-grey-100 px-3 py-1 font-r10-body text-[11px] font-bold tracking-[0.03em] text-r10-navy transition hover:border-r10-orange hover:text-r10-orange"
                            @click="appendLight(preset)"
                        >
                            + {{ preset }}
                        </button>
                    </div>
                </div>
                <SceneCues :scene-id="scene.id" />
            </div>
        </div>
    </div>
</template>
