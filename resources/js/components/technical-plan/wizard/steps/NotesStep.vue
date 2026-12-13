<script setup lang="ts">
import { computed } from 'vue';
import R10Dropzone from '@/components/r10/R10Dropzone.vue';
import R10FileChip from '@/components/r10/R10FileChip.vue';
import R10Textarea from '@/components/r10/R10Textarea.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import {
    acceptAttribute,
    discardAttachment,
    extensionHint as spellOutExtensions,
    uploadAttachment,
    validationError,
} from '@/lib/technical-plan/attachments';
import { stepEyebrow, uid } from '@/lib/technical-plan/plan';
import { usePlan, useWizardConfig } from '@/lib/technical-plan/planKey';
import type { PlanFile } from '@/types/technicalPlan';

const plan = usePlan();
const config = useWizardConfig();

const accept = computed(() => acceptAttribute(config.allowedExtensions));

const extensionHint = computed(() =>
    spellOutExtensions(config.allowedExtensions),
);

async function uploadFile(file: File): Promise<void> {
    const entry: PlanFile = {
        id: '',
        name: file.name,
        size: file.size,
        tempKey: uid(),
        status: 'uploading',
    };
    // Track the reactive proxy Vue stores in the array — mutating the raw
    // `entry` after push would not trigger a re-render.
    plan.extra.files.push(entry);
    const tracked = plan.extra.files[plan.extra.files.length - 1];

    const error = validationError(file, config, config.allowedExtensions);

    if (error) {
        tracked.status = 'error';
        tracked.error = error;

        return;
    }

    Object.assign(tracked, await uploadAttachment(file));
}

async function onFiles(files: FileList): Promise<void> {
    await Promise.all(Array.from(files).map((file) => uploadFile(file)));
}

async function removeFile(index: number): Promise<void> {
    const [removed] = plan.extra.files.splice(index, 1);

    await discardAttachment(removed?.id ?? '');
}
</script>

<template>
    <section class="animate-[r10fade_0.38s_ease]">
        <StepHeader
            :eyebrow="
                stepEyebrow(6, $t('technicalPlan.notes.eyebrow'), plan.meta)
            "
            :title="$t('technicalPlan.notes.title')"
            :lead="$t('technicalPlan.notes.lead')"
        />

        <R10Textarea
            v-model="plan.extra.notes"
            :label="$t('technicalPlan.notes.notes')"
            data-test="notes"
            :placeholder="$t('technicalPlan.notes.placeholder')"
            min-height="150px"
        />

        <div class="mt-6">
            <div
                class="mb-2.5 font-r10-body text-xs font-bold tracking-[0.12em] text-r10-ink uppercase"
            >
                {{ $t('technicalPlan.notes.files') }}
            </div>
            <R10Dropzone
                :label="$t('technicalPlan.notes.dropzone')"
                :hint="
                    $t('technicalPlan.files.allowed', {
                        extensions: extensionHint,
                    })
                "
                :accept="accept"
                multiple
                @files="onFiles"
            />

            <div
                v-if="plan.extra.files.length"
                class="mt-3.5 flex flex-col gap-2"
            >
                <R10FileChip
                    v-for="(file, index) in plan.extra.files"
                    :key="file.tempKey ?? file.id"
                    :file="file"
                    @remove="removeFile(index)"
                />
            </div>
        </div>
    </section>
</template>
