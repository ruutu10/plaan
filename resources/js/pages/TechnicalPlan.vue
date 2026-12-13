<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    computed,
    onBeforeUnmount,
    onMounted,
    provide,
    reactive,
    ref,
    watch,
} from 'vue';
import R10Button from '@/components/r10/R10Button.vue';
import LoginScreen from '@/components/technical-plan/wizard/LoginScreen.vue';
import Stepper from '@/components/technical-plan/wizard/Stepper.vue';
import EquipmentStep from '@/components/technical-plan/wizard/steps/EquipmentStep.vue';
import NotesStep from '@/components/technical-plan/wizard/steps/NotesStep.vue';
import ReviewStep from '@/components/technical-plan/wizard/steps/ReviewStep.vue';
import ScenesStep from '@/components/technical-plan/wizard/steps/ScenesStep.vue';
import ShowStep from '@/components/technical-plan/wizard/steps/ShowStep.vue';
import SoundStep from '@/components/technical-plan/wizard/steps/SoundStep.vue';
import StandardInfoStep from '@/components/technical-plan/wizard/steps/StandardInfoStep.vue';
import UnsavedChangesNotice from '@/components/technical-plan/wizard/UnsavedChangesNotice.vue';
import R10Layout from '@/layouts/R10Layout.vue';
import { failureMessage, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import {
    clearDraft,
    draftHoldsWork,
    outgrowsLocalDraft,
    readDraft,
    writeDraft,
} from '@/lib/technical-plan/draftStorage';
import { isReady } from '@/lib/technical-plan/files';
import {
    basisLabel,
    hasSoundErrors,
    hydratePlan,
    isSmokeAllowedAt,
    planFromBasis,
} from '@/lib/technical-plan/plan';
import {
    configKey,
    planKey,
    showValidationKey,
} from '@/lib/technical-plan/planKey';
import { isArchived, isDelivered } from '@/lib/technical-plan/planStatus';
import { soundHasSource } from '@/lib/technical-plan/sceneSounds';
import {
    hasUnsavedChanges,
    hasUploadsInFlight,
    LEAVE_PROMPT,
    leavesPage,
} from '@/lib/technical-plan/unsavedChanges';
import technicalPlan from '@/routes/technical-plan';
import type {
    Plan,
    PlanFile,
    PlanMeta,
    Scene,
    WizardConfig,
} from '@/types/technicalPlan';

const props = withDefaults(
    defineProps<{
        config: WizardConfig;
        initialPlan: Plan | null;
        /**
         * Whether this visitor may change the plan in front of them. False for
         * a guest — a share link opens the plan to read, and the login step is
         * what unlocks the rest of the wizard.
         */
        canEdit: boolean;
        /**
         * The night a reminder's link named, already resolved server-side. Set
         * only when the wizard was opened from one of those links, which is
         * also what lets it open past the first step — the step that would
         * otherwise be where this gets chosen.
         */
        initialPerformance?: PlanMeta | null;
        /** The step such a link asks for, counting from zero. */
        initialStep?: number;
    }>(),
    {
        initialPerformance: null,
        initialStep: 0,
    },
);

const plan = reactive<Plan>(hydratePlan(props.initialPlan));

// A reminder's link has already chosen the night, so the wizard starts with it
// filled in rather than making a performer who was just told which performance
// this is about pick it out of a list.
if (props.initialPerformance) {
    Object.assign(plan.meta, props.initialPerformance);
}

/**
 * Whether the steps are pointing out what is still missing. Off until a step
 * has been left with a half-finished answer — see `showValidationKey`.
 */
const showValidation = ref(false);

provide(planKey, plan);
provide(configKey, props.config);
provide(showValidationKey, showValidation);

/**
 * Keep the smoke answer true to the venue. The equipment step leaves the
 * question out for a hall that cannot take smoke, so the answer has to be given
 * here — a plan carrying the wizard's default "jah" into such a night would
 * tell the crew the opposite of the house rule.
 *
 * The answer is watched alongside the venue, not just the venue: starting the
 * plan over and copying an earlier one both write the whole equipment block,
 * and either can put a "jah" back without the location having moved.
 */
watch(
    () => [plan.meta.location, plan.equipment.smoke] as const,
    ([location, smoke]) => {
        if (smoke !== 'no' && !isSmokeAllowedAt(location, props.config)) {
            plan.equipment.smoke = 'no';
        }
    },
    { immediate: true },
);

const step = ref(props.initialStep);

/**
 * A plan opened by its share link, by somebody who may not change it: the
 * review page is the whole of it, as a document.
 */
const viewingOnly = computed(
    () => !props.canEdit && props.initialPlan !== null,
);

/**
 * An archived plan: its night has been played, so nobody may change it — the
 * server answers `canEdit` false for it whoever is asking, and logging in would
 * not unlock it. The review page is all there is, and no step leads to login.
 */
const archived = computed(() => isArchived(props.initialPlan?.status ?? null));

/** Whether the login step (0) is what the main panel is showing. */
const showLogin = ref(!props.canEdit && props.initialPlan === null);

// Login state
const loginBusy = ref(false);
const loginSent = ref(false);
const loginError = ref('');
const loginSentTo = ref('');

// Save state
const submitting = ref(false);
/** Whether a draft save — not a hand-in — is the one in flight. */
const savingDraft = ref(false);
const justSubmitted = ref(false);
/** Whether the draft just saved was written to the server. */
const justSavedDraft = ref(false);
/** Whether the submission just made updated a plan the crew already held. */
const justUpdated = ref(false);
const publicLink = ref('');
const linkCopied = ref(false);
const saveError = ref('');
/**
 * A save refused because somebody else saved the plan while this screen still
 * showed an older revision: the revision they saved it at, and whether the
 * refused save was a hand-in, so overwriting repeats the same one. Null when
 * nothing has been refused.
 */
const conflict = ref<{ revision: number; submit: boolean } | null>(null);

/* ---- Unsaved changes ------------------------------------------------- */

/** The content as it was last saved, or null for a plan never saved. */
const savedFingerprint = ref<string | null>(null);
const currentFingerprint = computed(() => JSON.stringify(planContent()));

/**
 * Whether the plan on screen differs from what the server holds — in which
 * case printing it or handing out its link would give somebody a plan nobody
 * else can see. See `hasUnsavedChanges()`.
 */
const unsavedChanges = computed(() =>
    hasUnsavedChanges({
        editable: props.canEdit,
        savedFingerprint: savedFingerprint.value,
        currentFingerprint: currentFingerprint.value,
        uploading: hasUploadsInFlight(plan),
    }),
);

/** Note that what is on screen is now what the server holds. */
function markSaved(): void {
    savedFingerprint.value = currentFingerprint.value;
}

/**
 * Whether leaving now would lose work. Only a saved plan is asked about: a
 * plan never saved is kept in this browser as its local draft, so nothing is
 * lost by leaving it. A saved one has no such copy.
 */
const leavingLosesChanges = computed(
    () => unsavedChanges.value && plan.token !== null,
);

/**
 * Off while the wizard moves its own address — adopting a saved plan's URL,
 * starting over — which keeps the plan on screen and loses nothing.
 */
let askBeforeLeaving = true;

/** Visit an address of the wizard's own without the leave prompt. */
function visitWithoutAsking(
    url: string,
    options: Parameters<typeof router.visit>[1],
): void {
    askBeforeLeaving = false;

    try {
        router.visit(url, options);
    } finally {
        askBeforeLeaving = true;
    }
}

/** Ask before the browser itself leaves: a reload, a closed tab, a typed address. */
function warnBeforeUnload(event: BeforeUnloadEvent): void {
    if (leavingLosesChanges.value) {
        event.preventDefault();
    }
}

let removeLeaveGuard: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('beforeunload', warnBeforeUnload);

    // Links inside the app never unload the page, so they are asked here.
    removeLeaveGuard = router.on('before', (event) => {
        if (
            askBeforeLeaving &&
            leavingLosesChanges.value &&
            leavesPage(event.detail.visit, window.location.pathname)
        ) {
            return window.confirm(LEAVE_PROMPT);
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warnBeforeUnload);
    removeLeaveGuard?.();
});

// AI state
const aiLoading = ref(false);
const aiResult = ref('');
const aiError = ref('');

const stepComponents = [
    ShowStep,
    StandardInfoStep,
    SoundStep,
    ScenesStep,
    EquipmentStep,
    NotesStep,
];

const nextLabel = computed(() =>
    step.value === 5
        ? t('technicalPlan.wizard.toReview')
        : t('technicalPlan.wizard.next'),
);

/**
 * Every plan names the night it is for — the performer whose evening is not on
 * the books picks the stand-in performance offered on the first step — so the
 * picker is the one step that has to be answered before the rest opens. The
 * server refuses a plan without it either way; this is what keeps somebody from
 * filling in seven steps before being told.
 */
const performanceChosen = computed(() => plan.meta.performanceId !== null);

/** Index of the sound step within `stepComponents`. */
const SOUND_STEP = 2;

/**
 * The step standing in the way of reaching `index`, or null when the way is
 * clear. The sound step is the one that can be half-answered — a "jah" whose
 * description was never written — and the rest of the wizard stays shut until
 * it is finished. Going back is always free.
 */
function blockingStep(index: number): number | null {
    return index > SOUND_STEP && hasSoundErrors(plan.sound) ? SOUND_STEP : null;
}

/* ---- Plan lifecycle -------------------------------------------------- */

function scrollTop(): void {
    window.scrollTo({ top: 0 });
}

function resetTransient(): void {
    justSubmitted.value = false;
    justSavedDraft.value = false;
    justUpdated.value = false;
    publicLink.value = '';
    linkCopied.value = false;
    saveError.value = '';
    conflict.value = null;
    aiResult.value = '';
    aiError.value = '';
    submitting.value = false;
    savingDraft.value = false;
    showValidation.value = false;
}

function loadIntoWizard(payload: Partial<Plan> | null, asNew = false): void {
    Object.assign(plan, hydratePlan(payload));

    if (asNew) {
        plan.token = null;
        plan.revision = null;
        // Nothing of the source plan's identity carries over: the copy is this
        // user's plan to hand in, so it is their address the document names.
        plan.authorEmail = null;
    }

    resetTransient();
    // Whatever is loaded here has not been saved as it stands: a blank plan,
    // or a copy that is about to become a plan of its own.
    savedFingerprint.value = null;
    step.value = 0;
    scrollTop();
}

/**
 * Take the wizard, as it now stands, to the blank wizard's own address. A plan
 * opened from a shared link lives at that link's URL; a new plan started from
 * there must leave it behind, or a reload would pull the shared plan back in.
 * The state is kept across the visit, so the plan on screen stays.
 */
function moveToWizardAddress(onArrive?: () => void): void {
    const wizardUrl = technicalPlan.index.url();

    if (window.location.pathname === wizardUrl) {
        onArrive?.();

        return;
    }

    visitWithoutAsking(wizardUrl, {
        replace: true,
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => onArrive?.(),
    });
}

function reset(): void {
    clearDraft();
    loadIntoWizard(null);
    moveToWizardAddress();
}

const REPLACE_DRAFT_PROMPT = t('technicalPlan.wizard.replaceDraftPrompt');

/**
 * Whether the plan on screen can be offered as the basis of a new one: it has
 * to be a saved plan, which anybody holding its link may copy.
 */
const canReuse = computed(() => plan.token !== null);

/**
 * Start a new plan from the one on screen. Nothing is copied yet: the wizard
 * goes back to the first step with the plan named as the new one's basis, and
 * its content comes in once a night has been picked. The plan on screen is not
 * touched — it is the server's copy that is used, which is why the offer is
 * held back while there are unsaved changes.
 */
function startFromThisPlan(): void {
    const token = plan.token;

    if (token === null || unsavedChanges.value) {
        return;
    }

    // The new plan takes this browser's draft slot; a half-written plan
    // already in it would be lost without anybody saying so.
    if (draftHoldsWork(readDraft()) && !window.confirm(REPLACE_DRAFT_PROMPT)) {
        return;
    }

    const fresh = planFromBasis(token, basisLabel(plan.meta));

    // Written down here rather than by the watch below: the page is still at
    // the source plan's address, where nothing is kept as the local draft.
    writeDraft({ step: 0, plan: fresh }, null);
    loadIntoWizard(fresh);

    // A guest reading a shared link needs an account to write a plan of their
    // own. The draft waits in this browser while they log in.
    moveToWizardAddress(() => {
        showLogin.value = !props.canEdit;
    });
}

function goTo(index: number): void {
    // Every step of a plan somebody is only reading is behind the login: the
    // stepper stays there to say so, and asking for one takes them to it.
    if (viewingOnly.value) {
        // Logging in would not open an archived plan, so it is not offered.
        if (!archived.value) {
            openLogin();
        }

        return;
    }

    // Nothing past the picker until the night has been chosen — see
    // `performanceChosen`. The stepper offers every step, so it is refused
    // here rather than only on the "Edasi" button.
    if (index > 0 && !performanceChosen.value) {
        step.value = 0;
        scrollTop();

        return;
    }

    // A step left half-answered sends the performer back to it with the
    // missing bits marked, rather than letting the plan reach the review page
    // (or the server) incomplete.
    const blocking = blockingStep(index);

    if (blocking !== null) {
        showValidation.value = true;
        step.value = blocking;
        scrollTop();

        return;
    }

    step.value = index;
    scrollTop();
}

function openLogin(): void {
    showLogin.value = true;
    scrollTop();
}

function closeLogin(): void {
    showLogin.value = false;
    scrollTop();
}

function goNext(): void {
    if (step.value < 6) {
        goTo(step.value + 1);
    }
}

function goBack(): void {
    if (step.value > 0) {
        goTo(step.value - 1);
    }
}

/* ---- Login ----------------------------------------------------------- */

async function sendLoginLink(email: string): Promise<void> {
    const trimmed = email.trim();

    if (!trimmed) {
        loginError.value = t('technicalPlan.wizard.login.emailMissing');

        return;
    }

    if (loginBusy.value) {
        return;
    }

    loginBusy.value = true;
    loginError.value = '';
    const { ok, data } = await requestJson('/api/tehnikaplaan/login', 'POST', {
        email: trimmed,
        // Somebody logging in from a shared plan is logging in to work on that
        // plan — the mailed link brings them back to it rather than to a blank
        // wizard.
        token: props.initialPlan ? plan.token : null,
    });
    loginBusy.value = false;

    if (ok) {
        loginSent.value = true;
        loginSentTo.value = trimmed;

        return;
    }

    loginError.value =
        (data.message as string) ?? t('technicalPlan.wizard.login.sendFailed');
}

/* ---- Save / submit --------------------------------------------------- */

/**
 * What a save sends: the plan's key, whether it is a hand-in, the revision the
 * editor has been working from, and the plan's own content. `force` is the
 * editor choosing to save over a plan somebody else has saved since.
 */
function buildPayload(submit: boolean, force = false): Record<string, unknown> {
    return {
        token: plan.token,
        submit,
        baseRevision: plan.revision,
        force,
        // Recorded by the first save only; see App\Actions\SaveTechnicalPlan.
        copiedFrom: plan.copiedFrom,
        ...planContent(),
    };
}

/** The plan's own content, exactly as a save would send it. */
function planContent(): Record<string, unknown> {
    return {
        meta: { ...plan.meta },
        sound: { ...plan.sound },
        scenes: plan.scenes.map((s) => ({
            id: s.id,
            name: s.name,
            light: s.light,
            sounds: s.sounds
                // A cue whose upload is still going (or has failed) has no
                // handle worth sending, and would fail the "link or file"
                // rule as an empty row. It stays in the wizard, not the plan.
                .filter(soundHasSource)
                .map((sound) => ({
                    id: sound.id,
                    url: sound.url.trim(),
                    file: isReady(sound.file)
                        ? {
                              id: sound.file.id,
                              name: sound.file.name,
                              size: sound.file.size,
                          }
                        : null,
                })),
            sound: s.sound,
            notes: s.notes,
            intermission: s.intermission,
            actMinutes: s.actMinutes,
        })),
        equipment: {
            items: plan.equipment.items.map((i) => ({ ...i })),
            smoke: plan.equipment.smoke,
            suggestions: plan.equipment.suggestions,
            suggestNote: plan.equipment.suggestNote,
        },
        extra: {
            notes: plan.extra.notes,
            files: plan.extra.files
                .filter((f) => f.status !== 'uploading' && f.status !== 'error')
                .map((f) => ({ id: f.id, name: f.name, size: f.size })),
        },
    };
}

/**
 * Move the wizard to the address a plan has just been given. Until this save
 * the plan lived in this browser alone; from here on it has a home on the
 * server, and the watch below stops keeping it as the local draft — so without
 * this a reload would show a blank wizard and the work would only be findable
 * through the plans listing.
 *
 * The visit `reset()` makes, in the other direction. It is the same page
 * component at both addresses, so keeping the state keeps the wizard exactly as
 * it stands — the plan on screen, the step it is on — and the `initialPlan` the
 * server sends back with the new address never overwrites what is being edited.
 */
function adoptPlanUrl(url: string): void {
    const { pathname } = new URL(url, window.location.origin);

    if (window.location.pathname === pathname) {
        return;
    }

    visitWithoutAsking(pathname, {
        replace: true,
        preserveState: true,
        preserveScroll: true,
    });
}

async function savePlan(submit: boolean, force = false): Promise<boolean> {
    saveError.value = '';
    conflict.value = null;

    const wasUnsaved = plan.token === null;

    const { ok, status, data } = await requestJson(
        '/api/tehnikaplaan',
        'POST',
        buildPayload(submit, force),
    );

    // Somebody else saved the plan since this screen loaded it. Their work is
    // not undone behind their back: the editor is asked to reload or to
    // overwrite on purpose, see ReviewStep.
    if (status === 409 && data.stale) {
        conflict.value = { revision: Number(data.revision), submit };

        return false;
    }

    if (!ok) {
        // A rejected key means the plan behind it is gone, so saving over it
        // can never succeed — starting over is the only way out, and the user
        // has to be told that rather than left pressing the button.
        const keyRejected = Boolean(
            (data.errors as Record<string, string[]> | undefined)?.token,
        );

        saveError.value = keyRejected
            ? t('technicalPlan.wizard.planGone')
            : failureMessage(
                  status,
                  data,
                  t('technicalPlan.wizard.saveFailed'),
              );

        return false;
    }

    plan.token = (data.token as string) ?? plan.token;
    plan.status = (data.status as string) ?? plan.status;
    plan.revision =
        typeof data.revision === 'number' ? data.revision : plan.revision;

    // The server has recorded where the plan came from; from here on it is a
    // plan of its own, and the first step stops naming its basis.
    if (wasUnsaved) {
        plan.basis = null;
        plan.copiedFrom = null;
    }

    if (data.publicUrl) {
        publicLink.value = data.publicUrl as string;

        // The plan has just been written down for the first time: the wizard
        // follows it to its own address.
        if (wasUnsaved) {
            adoptPlanUrl(publicLink.value);
        }
    }

    // Adopt the canonical attachment list — the server may have re-keyed files
    // as it moved them onto the plan, so keep the wizard in sync. The scenes
    // come back for the same reason: each carries its sound file's handle.
    if (Array.isArray(data.files)) {
        plan.extra.files = (data.files as PlanFile[]).map((f) => ({
            ...f,
            status: 'ready' as const,
        }));
    }

    if (Array.isArray(data.scenes)) {
        (data.scenes as Scene[]).forEach((saved, index) => {
            const scene = plan.scenes[index];

            if (!scene) {
                return;
            }

            // The payload leaves out cues whose upload had not finished, so the
            // saved list can be shorter than the one on screen. Cues are
            // matched by their row id rather than by position.
            const stored = new Map(
                (saved.sounds ?? []).map((sound) => [sound.id, sound]),
            );

            scene.sounds = scene.sounds.flatMap((sound) => {
                // The same rule `buildPayload` filtered on, asked again rather
                // than restated — the two have to agree or this drops the
                // wrong cues.
                if (!soundHasSource(sound)) {
                    // Still going up: nothing to reconcile yet, and the next
                    // save will carry it.
                    return [sound];
                }

                const match = stored.get(sound.id);

                // Sent but not returned — the server could not resolve its
                // file. The cue goes rather than pointing at nothing.
                if (!match) {
                    return [];
                }

                return [
                    {
                        ...sound,
                        url: match.url,
                        file: match.file
                            ? { ...match.file, status: 'ready' as const }
                            : null,
                    },
                ];
            });
        });
    }

    // Taken after the server's handles have been adopted, so what is on screen
    // now is what the server holds.
    markSaved();

    return true;
}

/**
 * Write the plan down as it stands without handing it in. Half an answer is
 * exactly what a draft is for, so nothing is gated here the way submitting is —
 * the server's rules ask for the missing detail only on a hand-in; see
 * App\Http\Requests\StoreTechnicalPlanRequest.
 */
async function saveDraft(force = false): Promise<void> {
    if (savingDraft.value || submitting.value) {
        return;
    }

    justSubmitted.value = false;
    justSavedDraft.value = false;

    savingDraft.value = true;
    const ok = await savePlan(false, force);
    savingDraft.value = false;

    if (ok) {
        justSavedDraft.value = true;
    }
}

async function submitPlan(force = false): Promise<void> {
    if (submitting.value || savingDraft.value) {
        return;
    }

    justSavedDraft.value = false;

    // A plan that reached the review step some other way — copied in, or opened
    // straight at it by a link — never passed the sound step's own gate, and
    // the server refuses a half-answered plan on submit either way.
    if (hasSoundErrors(plan.sound)) {
        showValidation.value = true;
        goTo(SOUND_STEP);

        return;
    }

    // Asked before the save, which moves the plan to Submitted either way.
    const wasDelivered = isDelivered(plan.status);

    submitting.value = true;
    const ok = await savePlan(true, force);
    submitting.value = false;

    if (ok) {
        justSubmitted.value = true;
        justUpdated.value = wasDelivered;
        clearDraft();
        window.scrollTo({
            top: document.body.scrollHeight,
            behavior: 'smooth',
        });
    }
}

/**
 * Hand out the link of the plan as the server holds it. Never saves: a link
 * that quietly wrote the editor's changes would update a plan the crew already
 * has without anybody pressing a save button, so it is only offered once
 * there is nothing unsaved to send.
 */
function createPublicLink(): void {
    if (unsavedChanges.value || !plan.token) {
        return;
    }

    linkCopied.value = false;
    publicLink.value = new URL(
        technicalPlan.public.url(plan.token),
        window.location.origin,
    ).href;
    copyLink();
}

/** Write the editor's version over the one somebody else saved since. */
function overwrite(): void {
    const submit = conflict.value?.submit ?? false;
    conflict.value = null;

    void (submit ? submitPlan(true) : saveDraft(true));
}

/**
 * Throw away this screen's changes and load the plan as the server now holds
 * it. The page's own state goes with them, so the wizard starts again from the
 * stored plan. It stays on the plan's own address, so the leave prompt does
 * not ask again about what the notice has already warned of.
 */
function reloadLatest(): void {
    router.visit(window.location.pathname, {
        preserveState: false,
        preserveScroll: true,
    });
}

function flashCopied(): void {
    linkCopied.value = true;
    window.setTimeout(() => (linkCopied.value = false), 2000);
}

function copyLink(): void {
    if (!publicLink.value) {
        return;
    }

    try {
        navigator.clipboard
            ?.writeText(publicLink.value)
            .then(flashCopied, flashCopied);
    } catch {
        flashCopied();
    }
}

function download(): void {
    window.print();
}

async function aiReview(): Promise<void> {
    if (aiLoading.value) {
        return;
    }

    aiLoading.value = true;
    aiError.value = '';
    aiResult.value = '';
    const { ok, status, data } = await requestJson(
        '/api/tehnikaplaan/ai-review',
        'POST',
        buildPayload(false),
    );
    aiLoading.value = false;

    if (ok) {
        aiResult.value = (data.review as string) ?? '';
    } else {
        aiError.value = failureMessage(
            status,
            data,
            t('technicalPlan.review.ai.failed'),
        );
    }
}

/* ---- Local draft persistence ---------------------------------------- */

onMounted(() => {
    if (props.initialPlan) {
        // Taken once the steps have settled the plan on mount (the smoke rule,
        // say), so their own tidying does not count as the editor's change.
        markSaved();

        return;
    }

    const saved = readDraft();

    if (!saved?.plan) {
        return;
    }

    // A link that names a night overrides the stored draft — unless the draft
    // is for that very night, in which case the performer is coming back to
    // work they have already started and it would be theirs to lose.
    if (props.initialPerformance) {
        if (
            saved.plan.meta?.performanceId ===
            props.initialPerformance.performanceId
        ) {
            Object.assign(plan, hydratePlan(saved.plan));
            // The work is the draft's, but the night's details are the
            // server's: the draft's copy may predate a rename, or a field the
            // wizard has since started keeping.
            Object.assign(plan.meta, props.initialPerformance);
        }

        return;
    }

    Object.assign(plan, hydratePlan(saved.plan));

    if (typeof saved.step === 'number') {
        step.value = Math.min(Math.max(saved.step, 0), 6);
    }
});

watch(
    [plan, step],
    () => {
        if (outgrowsLocalDraft(plan)) {
            clearDraft();

            return;
        }

        // A plan opened by its share link is never this browser's draft —
        // whether it is being read or edited, it is saved at its own link, and
        // storing it here would prefill the next new plan with it. The draft
        // this browser has half-written of its own must survive the visit.
        writeDraft({ step: step.value, plan }, props.initialPlan);
    },
    { deep: true },
);
</script>

<template>
    <Head :title="$t('technicalPlan.review.readOnly.title')" />

    <R10Layout
        :title="$t('technicalPlan.review.readOnly.title')"
        :no-print-header="true"
    >
        <div
            class="r10-print-sheet mx-auto flex max-w-[1160px] flex-wrap items-start gap-6 px-4 pt-6 pb-12 sm:px-6 sm:pt-9 sm:pb-16 lg:gap-[30px]"
        >
            <Stepper
                :step="step"
                :optional-steps="[2, 5, 6]"
                :login-active="showLogin"
                :wizard-clickable="canEdit || (viewingOnly && !archived)"
                :login-clickable="!canEdit && !archived"
                :show-reset="canEdit"
                :show-reuse="canReuse"
                :reuse-disabled="unsavedChanges"
                :unsaved-changes="unsavedChanges"
                @go="goTo"
                @login="openLogin"
                @reset="reset"
                @reuse="startFromThisPlan"
            />

            <main
                class="r10-print-sheet min-w-0 flex-1 basis-[520px] rounded-[22px] border border-r10-grey-200 bg-white p-4 shadow-[0_6px_18px_rgba(10,14,23,0.1)] sm:p-6 lg:p-10"
            >
                <LoginScreen
                    v-if="showLogin"
                    :busy="loginBusy"
                    :sent="loginSent"
                    :error="loginError"
                    :sent-to="loginSentTo"
                    :viewing-plan="viewingOnly"
                    @send-link="sendLoginLink"
                    @back="closeLogin"
                />

                <template v-else>
                    <component
                        :is="stepComponents[step]"
                        v-if="canEdit && step < 6"
                    />

                    <ReviewStep
                        v-else
                        :read-only="!canEdit"
                        :archived="archived"
                        :submitting="submitting"
                        :saving-draft="savingDraft"
                        :just-submitted="justSubmitted"
                        :just-saved-draft="justSavedDraft"
                        :just-updated="justUpdated"
                        :save-error="saveError"
                        :public-link="publicLink"
                        :link-copied="linkCopied"
                        :ai-loading="aiLoading"
                        :ai-result="aiResult"
                        :ai-error="aiError"
                        :unsaved-changes="unsavedChanges"
                        :stale-revision="conflict?.revision ?? null"
                        @submit="submitPlan()"
                        @save-draft="saveDraft()"
                        @download="download"
                        @create-link="createPublicLink"
                        @copy-link="copyLink"
                        @ai-review="aiReview"
                        @reload-latest="reloadLatest"
                        @overwrite="overwrite"
                    />

                    <!-- Both buttons and the counter rarely fit one phone-width
                         line, so the counter takes its own line above them. -->
                    <!-- The Stepper's warning is out of sight once it folds
                         away on a narrow screen, so it is said here too. -->
                    <UnsavedChangesNotice
                        v-if="unsavedChanges"
                        class="r10-no-print mt-9 lg:hidden"
                    />

                    <div
                        v-if="canEdit"
                        class="r10-no-print mt-9 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-r10-grey-200 pt-6"
                    >
                        <R10Button
                            v-if="step > 0"
                            variant="outline"
                            size="md"
                            class="order-2 sm:order-none"
                            @click="goBack"
                        >
                            {{ $t('common.actions.back') }}
                        </R10Button>
                        <span
                            class="order-1 w-full text-center text-xs font-bold tracking-[0.1em] text-r10-grey-500 uppercase sm:order-none sm:ml-auto sm:w-auto sm:text-left"
                        >
                            <template v-if="!performanceChosen">
                                {{ $t('technicalPlan.wizard.pickPerformance') }}
                            </template>
                            <template v-else>{{
                                $t('technicalPlan.wizard.stepOf', {
                                    step: step + 1,
                                    count: 7,
                                })
                            }}</template>
                        </span>
                        <R10Button
                            v-if="step < 6"
                            variant="primary"
                            size="md"
                            :disabled="!performanceChosen"
                            class="order-3 ml-auto sm:order-none sm:ml-0"
                            @click="goNext"
                        >
                            {{ nextLabel }}
                        </R10Button>
                    </div>
                </template>
            </main>
        </div>
    </R10Layout>
</template>
