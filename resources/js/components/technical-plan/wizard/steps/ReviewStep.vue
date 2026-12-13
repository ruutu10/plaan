<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    CircleCheck,
    Download,
    Link2,
    Save,
    Send,
    Sparkles,
    Spotlight,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Diamond from '@/components/r10/Diamond.vue';
import R10Button from '@/components/r10/R10Button.vue';
import R10Notice from '@/components/r10/R10Notice.vue';
import StepHeader from '@/components/r10/StepHeader.vue';
import PlanComments from '@/components/technical-plan/document/PlanComments.vue';
import PlanDocument from '@/components/technical-plan/document/PlanDocument.vue';
import ScenePlayback from '@/components/technical-plan/scenes/ScenePlayback.vue';
import { failureMessage, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import { stepEyebrow } from '@/lib/technical-plan/plan';
import { usePlan } from '@/lib/technical-plan/planKey';
import {
    canSaveDraft,
    isDelivered,
    primaryActionLabel,
} from '@/lib/technical-plan/planStatus';
import { presentPlan } from '@/lib/technical-plan/presentPlan';
import technicalPlan from '@/routes/technical-plan';
import type { AuthAbilities, User } from '@/types';

const plan = usePlan();
const page = usePage<{
    auth: { user: User | null; can?: AuthAbilities };
}>();

const props = withDefaults(
    defineProps<{
        submitting: boolean;
        /** Whether the save in flight is a draft save rather than a hand-in. */
        savingDraft: boolean;
        justSubmitted: boolean;
        /** Whether the plan was just written down as a draft. */
        justSavedDraft: boolean;
        /**
         * Whether the submission just made was an update to a plan the crew
         * already held, rather than a first hand-in. Read from the status the
         * plan carried before the save, so it does not change under the notice
         * once that save has moved the plan to Submitted.
         */
        justUpdated: boolean;
        saveError: string;
        publicLink: string;
        linkCopied: boolean;
        aiLoading: boolean;
        aiResult: string;
        aiError: string;
        /**
         * A plan opened by its share link without the right to change it: the
         * document is all there is, and everything that would write to the
         * plan — or spend the house's money on an AI review — is gone with it.
         */
        readOnly?: boolean;
        /**
         * Whether the plan has been archived — its night played — which is why
         * it is read only for everybody, signed in or not.
         */
        archived?: boolean;
        /**
         * Whether the plan on screen has changes the server does not hold. The
         * PDF and the share link wait for them to be saved, so no copy of the
         * plan leaves this browser that nobody else can see.
         */
        unsavedChanges?: boolean;
        /**
         * The revision somebody else saved the plan at since this screen loaded
         * it, which is why the last save was refused. Null when none was.
         */
        staleRevision?: number | null;
    }>(),
    {
        readOnly: false,
        archived: false,
        unsavedChanges: false,
        staleRevision: null,
    },
);

defineEmits<{
    submit: [];
    'save-draft': [];
    download: [];
    'create-link': [];
    'copy-link': [];
    'ai-review': [];
    'reload-latest': [];
    overwrite: [];
}>();

/**
 * The document the performer reads, rendered by the same rules the mail uses —
 * see `presentPlan()` and `App\Http\Resources\PlanDocument`.
 *
 * A saved plan names its own author as the contact, so a technician or a
 * team-mate opening it reads the same document the mail sent out. The signed-in
 * user stands in only for a plan that has no author yet: the one being written
 * here, which this user is about to hand in.
 */
const doc = computed(() =>
    presentPlan(plan, plan.authorEmail ?? page.props.auth.user?.email ?? null),
);

/** Whether the technician's focused scene-by-scene view is open. */
const playbackOpen = ref(false);

/**
 * A plan the technical team is already holding is not handed in again — its
 * changes are saved onto it — and the button says so, so nobody presses it
 * expecting the crew to be told all over again. See {@see primaryActionLabel}.
 */
const alreadySubmitted = computed(() => isDelivered(plan.status));

const submitLabel = computed(() =>
    primaryActionLabel(plan.status, props.submitting),
);

/** Why the PDF and the link are shut, said on the buttons themselves. */
const unsavedHint = t('technicalPlan.review.unsavedHint');

/** Whether there is a saved plan whose link can be handed out as it stands. */
const linkAvailable = computed(
    () => Boolean(plan.token) && !props.unsavedChanges,
);

/** The icon says what the label says: a hand-in sends, an update saves. */
const submitIcon = computed(() => (alreadySubmitted.value ? Save : Send));

/**
 * A plan the crew is holding is not saved as a draft any more — the only thing
 * left to do with it is update it — so the draft button goes once it has been
 * handed in. See {@see canSaveDraft}.
 */
const showDraftButton = computed(() => canSaveDraft(plan));

const draftLabel = computed(() => {
    if (props.savingDraft) {
        return t('technicalPlan.review.saving');
    }

    return plan.token
        ? t('technicalPlan.review.updateDraft')
        : t('technicalPlan.review.saveDraft');
});

/** Whether either save is in flight, and so both buttons are shut. */
const busy = computed(() => props.submitting || props.savingDraft);

/**
 * Whether the plan on screen is saved but still nobody's but its author's. A
 * saved draft looks finished — it has a link, it prints, it is in the plans
 * listing — so for as long as it is one, the review page says outright that the
 * technical team has not been handed it.
 */
const savedAsDraft = computed(
    () => !props.readOnly && showDraftButton.value && Boolean(plan.token),
);

/**
 * Whether the reader is a technician looking at a plan handed in but not yet
 * confirmed. The page then reminds them of it and offers the confirmation in
 * one click — the same move as the status picker on the plan's details page.
 */
const awaitsConfirmation = computed(
    () =>
        page.props.auth.can?.editAllTechnicalPlans === true &&
        Boolean(plan.token) &&
        plan.status === 'submitted',
);

const confirming = ref(false);
const confirmError = ref('');
/** Whether this reader confirmed the plan on this page just now. */
const justConfirmed = ref(false);

async function confirmPlan(): Promise<void> {
    confirming.value = true;
    confirmError.value = '';

    const response = await requestJson(
        technicalPlan.confirm.url(plan.token as string),
        'POST',
    );

    confirming.value = false;

    if (!response.ok) {
        confirmError.value = failureMessage(
            response.status,
            response.data,
            t('technicalPlan.review.confirm.failed'),
        );

        return;
    }

    plan.status = (response.data.status as string) ?? 'received';
    justConfirmed.value = true;
}
</script>

<template>
    <section class="animate-[r10fade_0.38s_ease]">
        <div class="r10-no-print">
            <StepHeader
                v-if="readOnly"
                :eyebrow="$t('technicalPlan.wizard.steps.review')"
                :title="$t('technicalPlan.review.readOnly.title')"
                :lead="
                    archived
                        ? $t('technicalPlan.review.readOnly.archivedLead')
                        : $t('technicalPlan.review.readOnly.sharedLead')
                "
            />

            <StepHeader
                v-else
                :eyebrow="
                    stepEyebrow(
                        7,
                        $t('technicalPlan.wizard.steps.review'),
                        plan.meta,
                    )
                "
                :title="$t('technicalPlan.review.title')"
                :lead="$t('technicalPlan.review.lead')"
            />

            <R10Notice v-if="archived" class="mb-6" data-test="archived-notice">
                {{ $t('technicalPlan.review.readOnly.archivedNotice') }}
            </R10Notice>

            <R10Notice v-else-if="readOnly" class="mb-6">
                {{ $t('technicalPlan.review.readOnly.sharedNotice') }}
            </R10Notice>

            <!-- A technician's reminder that the plan is still waiting on
                 them, and the one click that ends the wait. -->
            <R10Notice
                v-if="awaitsConfirmation"
                class="mb-6"
                data-test="confirm-reminder"
            >
                <div
                    class="flex flex-wrap items-center gap-x-5 gap-y-3 sm:flex-nowrap"
                >
                    <div>
                        <div class="mb-0.5 font-r10-body text-sm font-bold">
                            {{ $t('technicalPlan.review.confirm.title') }}
                        </div>
                        <div>
                            {{ $t('technicalPlan.review.confirm.body') }}
                        </div>
                    </div>
                    <R10Button
                        variant="primary"
                        size="md"
                        class="shrink-0 sm:ml-auto"
                        :disabled="confirming"
                        data-test="confirm-plan"
                        @click="confirmPlan"
                    >
                        {{
                            confirming
                                ? $t('technicalPlan.review.confirm.confirming')
                                : $t('technicalPlan.review.confirm.action')
                        }}
                        <CircleCheck class="h-4 w-4" aria-hidden="true" />
                    </R10Button>
                </div>
                <div v-if="confirmError" class="mt-2 font-bold">
                    {{ confirmError }}
                </div>
            </R10Notice>

            <R10Notice
                v-if="justConfirmed"
                tone="success"
                class="mb-6"
                data-test="confirmed-notice"
            >
                <div class="font-r10-body text-sm font-bold text-white">
                    {{ $t('technicalPlan.review.confirm.done') }}
                </div>
            </R10Notice>
        </div>

        <!-- Printable document -->
        <PlanDocument :doc="doc" :performance-url="plan.meta.performanceUrl">
            <template #scenes-action>
                <R10Button
                    variant="outline"
                    size="sm"
                    :title="$t('technicalPlan.playback.title')"
                    :aria-label="$t('technicalPlan.playback.title')"
                    class="r10-no-print ml-auto"
                    @click="playbackOpen = true"
                >
                    <Spotlight class="h-4 w-4" />
                </R10Button>
            </template>
        </PlanDocument>

        <!-- A saved draft is nobody's but its author's until the button below
             is pressed, and this is what says so. -->
        <R10Notice
            v-if="savedAsDraft"
            class="r10-no-print mt-[26px]"
            data-test="draft-warning"
        >
            <div class="mb-0.5 font-r10-body text-sm font-bold">
                <template v-if="justSavedDraft">
                    {{ $t('technicalPlan.review.draft.justSaved') }}
                </template>
                <template v-else>
                    {{ $t('technicalPlan.review.draft.isDraft') }}
                </template>
            </div>
            <div>
                {{ $t('technicalPlan.review.draft.body') }}
            </div>
        </R10Notice>

        <!-- Actions -->
        <div class="r10-no-print mt-[26px] flex flex-wrap gap-3.5">
            <!-- Icons trail the label, as they do on the plans listing. They
                 label nothing the words do not already say, so they stay
                 `aria-hidden` and the button reads the same to a screen
                 reader as it did without them. -->
            <R10Button
                variant="outline"
                size="lg"
                :disabled="unsavedChanges"
                :title="unsavedChanges ? unsavedHint : undefined"
                data-test="open-pdf"
                @click="$emit('download')"
            >
                {{ $t('technicalPlan.review.openPdf') }}
                <Download class="h-4 w-4" aria-hidden="true" />
            </R10Button>
            <template v-if="!readOnly">
                <R10Button
                    variant="outline"
                    size="md"
                    :disabled="busy || !linkAvailable"
                    :title="unsavedChanges ? unsavedHint : undefined"
                    data-test="share-link"
                    @click="$emit('create-link')"
                >
                    {{ $t('technicalPlan.review.shareLink') }}
                    <Link2 class="h-4 w-4" aria-hidden="true" />
                </R10Button>
                <R10Button
                    variant="outline"
                    size="md"
                    :disabled="aiLoading"
                    data-test="ai-review"
                    @click="$emit('ai-review')"
                >
                    {{ $t('technicalPlan.review.ai.action') }}
                    <Sparkles class="h-4 w-4" aria-hidden="true" />
                </R10Button>
                <R10Button
                    v-if="showDraftButton"
                    variant="outline"
                    size="md"
                    :disabled="busy"
                    data-test="save-draft"
                    @click="$emit('save-draft')"
                >
                    {{ draftLabel }}
                    <Save class="h-4 w-4" aria-hidden="true" />
                </R10Button>
                <R10Button
                    variant="primary"
                    size="md"
                    :disabled="busy"
                    :class="
                        unsavedChanges
                            ? 'animate-[r10pulse_2s_ease-out_infinite] motion-reduce:animate-none'
                            : undefined
                    "
                    data-test="submit-plan"
                    @click="$emit('submit')"
                >
                    {{ submitLabel }}
                    <component
                        :is="submitIcon"
                        class="h-4 w-4"
                        aria-hidden="true"
                    />
                </R10Button>
            </template>
        </div>

        <!-- Somebody else saved the plan while this screen showed an older
             version. Neither way out is taken for the editor: reloading loses
             their changes, overwriting loses the other person's. -->
        <R10Notice
            v-if="staleRevision !== null"
            class="r10-no-print mt-4"
            data-test="stale-revision"
        >
            <div class="mb-0.5 font-r10-body text-sm font-bold">
                {{
                    $t('technicalPlan.review.stale.title', {
                        revision: staleRevision,
                    })
                }}
            </div>
            <div>
                {{ $t('technicalPlan.review.stale.body') }}
            </div>
            <div class="mt-3 flex flex-wrap gap-2.5">
                <R10Button
                    variant="outline"
                    size="sm"
                    data-test="reload-latest"
                    @click="$emit('reload-latest')"
                >
                    {{ $t('technicalPlan.review.stale.reload') }}
                </R10Button>
                <R10Button
                    variant="primary"
                    size="sm"
                    :disabled="busy"
                    data-test="overwrite"
                    @click="$emit('overwrite')"
                >
                    {{ $t('technicalPlan.review.stale.overwrite') }}
                </R10Button>
            </div>
        </R10Notice>

        <R10Notice v-if="saveError" class="r10-no-print mt-4">
            {{ saveError }}
        </R10Notice>

        <R10Notice v-if="aiLoading" tone="busy" class="r10-no-print mt-4">
            {{ $t('technicalPlan.review.ai.loading') }}
        </R10Notice>

        <R10Notice v-if="aiError" class="r10-no-print mt-4">
            {{ aiError }}
        </R10Notice>

        <div
            v-if="aiResult"
            class="r10-no-print mt-4 overflow-hidden rounded-[14px] border border-r10-grey-200"
        >
            <div
                class="flex flex-wrap items-center gap-2.5 bg-r10-navy px-4 py-3.5 sm:px-5"
            >
                <Diamond :size="10" />
                <span
                    class="font-r10-display text-sm font-semibold tracking-[0.04em] text-white uppercase"
                >
                    {{ $t('technicalPlan.review.ai.title') }}
                </span>
                <button
                    type="button"
                    class="ml-auto shrink-0 cursor-pointer rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 font-r10-body text-[11px] font-bold tracking-[0.06em] text-white uppercase"
                    @click="$emit('ai-review')"
                >
                    {{ $t('technicalPlan.review.ai.again') }}
                </button>
            </div>
            <div
                class="markdown bg-white px-4 py-5 font-r10-body text-sm leading-relaxed break-words text-r10-ink sm:px-[22px]"
                v-html="aiResult"
            ></div>
            <div
                class="bg-white px-4 pb-4 text-xs text-r10-grey-500 sm:px-[22px]"
            >
                {{ $t('technicalPlan.review.ai.disclaimer') }}
            </div>
        </div>

        <R10Notice
            v-if="justSubmitted"
            tone="success"
            class="r10-no-print mt-4"
        >
            <div v-if="justUpdated">
                <div class="mb-0.5 font-r10-body text-sm font-bold text-white">
                    {{ $t('technicalPlan.review.submitted.updatedTitle') }}
                </div>
                <div class="text-[13px] leading-normal text-r10-navy-200">
                    {{ $t('technicalPlan.review.submitted.updatedBody') }}
                </div>
            </div>
            <div v-else>
                <div class="mb-0.5 font-r10-body text-sm font-bold text-white">
                    {{ $t('technicalPlan.review.submitted.title') }}
                </div>
                <i18n-t
                    keypath="technicalPlan.review.submitted.body"
                    tag="div"
                    class="text-[13px] leading-normal text-r10-navy-200"
                >
                    <template #status>
                        <strong class="text-white">{{
                            $t('technicalPlan.status.submitted')
                        }}</strong>
                    </template>
                </i18n-t>
            </div>
        </R10Notice>

        <div
            v-if="publicLink"
            class="r10-no-print mt-4 rounded-[14px] border border-r10-grey-200 bg-r10-grey-100 px-4 py-5 sm:px-[22px]"
        >
            <div class="mb-2 flex items-center gap-2">
                <Diamond :size="9" />
                <span
                    class="font-r10-body text-xs font-semibold tracking-[0.12em] text-r10-ink uppercase"
                >
                    {{ $t('technicalPlan.review.publicLink.title') }}
                </span>
            </div>
            <p class="mt-0 mb-3 max-w-[66ch] text-[13px] text-r10-grey-500">
                {{ $t('technicalPlan.review.publicLink.lead') }}
            </p>
            <div class="flex flex-wrap items-center gap-2.5">
                <input
                    type="text"
                    readonly
                    :value="publicLink"
                    class="min-w-0 shrink grow basis-full rounded-lg border-2 border-r10-grey-200 bg-white px-3.5 py-2.5 font-mono text-xs text-r10-ink outline-none sm:basis-0"
                />
                <button
                    type="button"
                    class="shrink-0 cursor-pointer rounded-full border-2 border-r10-navy bg-white px-[22px] py-2.5 font-r10-body text-[13px] font-bold tracking-[0.04em] text-r10-navy uppercase transition hover:bg-r10-navy hover:text-white"
                    @click="$emit('copy-link')"
                >
                    {{ $t('technicalPlan.review.publicLink.copy') }}
                </button>
                <span
                    v-if="linkCopied"
                    class="text-[13px] font-bold text-r10-navy"
                    >{{ $t('technicalPlan.review.publicLink.copied') }}</span
                >
            </div>
        </div>

        <!-- The conversation about the plan. A plan that has never been saved
             has no key to hang a thread on, and nobody to talk to about it
             yet either — the section appears with the plan's first save. -->
        <PlanComments v-if="plan.token" :token="plan.token" />

        <ScenePlayback v-if="playbackOpen" @close="playbackOpen = false" />
    </section>
</template>
