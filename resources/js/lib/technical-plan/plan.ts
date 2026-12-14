import { t } from '@/lib/i18n';
import type {
    Plan,
    PlanBasis,
    PlanFile,
    PlanMeta,
    PlanSound,
    Scene,
    SceneSound,
    WizardConfig,
} from '@/types/technicalPlan';
import { storedFile } from './files';
import { soundHasSource } from './sceneSounds';

export const STEP_LABELS = (
    [
        'performance',
        'info',
        'sound',
        'scenes',
        'equipment',
        'notes',
        'review',
    ] as const
).map((step) => t(`technicalPlan.wizard.steps.${step}`));

/**
 * The line above a wizard step's title: where the writer is in the wizard,
 * which night the plan is for, and what this step is about — so a performer
 * several steps in still sees which evening they are writing for. The night
 * reads as the format's name, with the act's own title after it on a shared
 * evening; it is left out while no night has been picked.
 */
export function stepEyebrow(
    step: number,
    section: string,
    meta: Pick<PlanMeta, 'formatName' | 'title'>,
): string {
    const night = [meta.formatName, meta.title]
        .map((part) => part?.trim())
        .filter(Boolean)
        .join(' — ');

    return [
        t('technicalPlan.wizard.stepOf', { step, count: STEP_LABELS.length }),
        night,
        section,
    ]
        .filter(Boolean)
        .join(' · ');
}

export function uid(): string {
    return 's' + Math.random().toString(36).slice(2, 9);
}

export const SCENE_ID_PREFIX = 'stseen-';
export const SOUND_ID_PREFIX = 'heli-';

/**
 * Build the next sequential id under a prefix (`stseen-1`, `heli-2`, …) from the
 * highest number already used, so ids stay unique after reorders and deletes —
 * which is what keeps Vue's list keys honest while a row is being dragged.
 *
 * The pattern is built from the prefix rather than written out beside it, so
 * the two cannot drift apart.
 */
export function nextSequentialId(ids: string[], prefix: string): string {
    const pattern = new RegExp(`^${prefix}(\\d+)$`);

    const highest = ids.reduce((max, id) => {
        const match = pattern.exec(id);

        return match ? Math.max(max, Number(match[1])) : max;
    }, 0);

    return `${prefix}${highest + 1}`;
}

export function nextSceneId(scenes: Scene[]): string {
    return nextSequentialId(
        scenes.map((scene) => scene.id),
        SCENE_ID_PREFIX,
    );
}

/** The next cue id within one scene — see {@see nextSequentialId}. */
export function nextSoundId(sounds: SceneSound[]): string {
    return nextSequentialId(
        sounds.map((sound) => sound.id),
        SOUND_ID_PREFIX,
    );
}

/**
 * Close every scene card. A plan of a dozen scenes is unreadable with all of
 * them open, so the step opens on the list of headings and the scene being
 * worked on is the one opened by hand.
 */
export function collapseScenes(scenes: Scene[]): void {
    scenes.forEach((scene) => {
        scene.collapsed = true;
    });
}

export function blankScene(id: string = `${SCENE_ID_PREFIX}1`): Scene {
    return {
        id,
        name: '',
        light: '',
        sounds: [],
        sound: '',
        notes: '',
        intermission: null,
        actMinutes: null,
        collapsed: false,
    };
}

/**
 * The sound step's answers that are still owed a description. Saying "jah" to
 * either question is only half an answer — a microphone nobody has counted or
 * an instrument nobody has named tells the technician nothing — so the detail
 * behind a "jah" is the one thing the step insists on. Mirrors the
 * `required_if` rules in `StoreTechnicalPlanRequest`.
 */
export function soundErrors(sound: PlanSound): {
    micsDetail: string;
    musicianDetail: string;
} {
    return {
        micsDetail:
            sound.micsMode === 'yes' && !sound.micsDetail.trim()
                ? t('technicalPlan.sound.errors.micsDetail')
                : '',
        musicianDetail:
            sound.musicianMode === 'yes' && !sound.musicianDetail.trim()
                ? t('technicalPlan.sound.errors.musicianDetail')
                : '',
    };
}

/** Whether the sound step has an unanswered "jah" holding the wizard up. */
export function hasSoundErrors(sound: PlanSound): boolean {
    return Object.values(soundErrors(sound)).some(Boolean);
}

/**
 * Whether the technician may use smoke at the venue this plan is filed under.
 *
 * The halls that cannot take it are named server-side in
 * `config/technical_plan.php` and handed to the wizard, because the rule
 * belongs to the house rather than to the browser. A performance's location is
 * free text as the board writes it, so each name is looked for anywhere inside
 * it: "improkeskus" catches "Tartu improkeskus" and "improkeskuse BB" too.
 *
 * A night with no location named is still asked the question. An absent venue
 * is an unknown one, not the house's own room, and guessing "no" there would
 * take away a choice the hall might well allow.
 */
export function isSmokeAllowedAt(
    location: string,
    config: Pick<WizardConfig, 'smokeNotPossible'>,
): boolean {
    const venue = location.trim().toLowerCase();

    if (venue === '') {
        return true;
    }

    return !config.smokeNotPossible.some((name) =>
        venue.includes(name.trim().toLowerCase()),
    );
}

/**
 * A scene's cues as they come back from the server, each given the row id the
 * wizard keys its list on. An entry left with neither a file nor a link is
 * dropped: it would show as an empty row nobody could fill in.
 */
function storedSounds(sounds: SceneSound[] | null | undefined): SceneSound[] {
    return (sounds ?? [])
        .map((sound, index) => ({
            id: sound.id || `${SOUND_ID_PREFIX}${index + 1}`,
            url: sound.url ?? '',
            file: storedFile(sound.file),
        }))
        .filter(soundHasSource);
}

/**
 * Every blank plan opens and closes on the same template, most shows have these
 */
function defaultScenes(): Scene[] {
    return [
        {
            ...blankScene(`${SCENE_ID_PREFIX}1`),
            name: t('technicalPlan.defaultScenes.entrance.name'),
            light: t('technicalPlan.scene.lightPresets.general'),
            sound: t('technicalPlan.defaultScenes.entrance.sound'),
            notes: t('technicalPlan.defaultScenes.entrance.notes'),
        },
        {
            ...blankScene(`${SCENE_ID_PREFIX}2`),
            name: t('technicalPlan.defaultScenes.scenes.name'),
            light: t('technicalPlan.scene.lightPresets.general'),
        },
        {
            ...blankScene(`${SCENE_ID_PREFIX}3`),
            name: t('technicalPlan.defaultScenes.exit.name'),
            light: t('technicalPlan.scene.lightPresets.general'),
            notes: t('technicalPlan.defaultScenes.exit.notes'),
        },
    ];
}

export function blankPlan(): Plan {
    return {
        token: null,
        status: 'draft',
        revision: null,
        submittedAt: null,
        authorEmail: null,
        copiedFrom: null,
        basis: null,
        meta: {
            performanceId: null,
            performanceUrl: null,
            performer: '',
            formatName: '',
            title: '',
            performanceDate: '',
            startTime: '',
            location: '',
            duration: null,
            description: '',
            technicians: [],
        },
        sound: {
            micsMode: 'no',
            micsDetail: '',
            musicianMode: 'no',
            musicianDetail: '',
        },
        scenes: defaultScenes(),
        equipment: {
            items: [],
            smoke: 'yes',
            suggestions: 'yes',
            suggestNote: '',
        },
        extra: {
            notes: '',
            files: [],
        },
    };
}

/**
 * Merge an incoming block onto its blank defaults, ignoring keys that arrived
 * empty. Every wizard field is optional server-side, so a stored plan can carry
 * `null` where the wizard's `Plan` shape promises a string — letting those
 * through would blow up the first `.trim()` that touches them.
 */
function mergeDefined<T extends object>(
    base: T,
    incoming: Partial<T> | null | undefined,
): T {
    const defined = Object.fromEntries(
        Object.entries(incoming ?? {}).filter(([, value]) => value != null),
    ) as Partial<T>;

    return { ...base, ...defined };
}

/**
 * Merge an incoming (possibly partial) payload onto a blank plan so the
 * wizard always has every field present.
 */
export function hydratePlan(payload: Partial<Plan> | null | undefined): Plan {
    const base = blankPlan();

    if (!payload) {
        return base;
    }

    return {
        token: payload.token ?? null,
        // A saved plan keeps the status it was loaded with; only a plan that
        // has never reached the server is a draft.
        status: payload.status ?? base.status,
        revision: payload.revision ?? null,
        submittedAt: payload.submittedAt ?? null,
        authorEmail: payload.authorEmail ?? null,
        copiedFrom: payload.copiedFrom ?? null,
        basis: hydrateBasis(payload.basis),
        meta: mergeDefined(base.meta, payload.meta),
        sound: mergeDefined(base.sound, payload.sound),
        scenes:
            payload.scenes && payload.scenes.length
                ? payload.scenes.map((s, index) => ({
                      ...mergeDefined(blankScene(), s),
                      id: `${SCENE_ID_PREFIX}${index + 1}`,
                      sounds: storedSounds(s.sounds),
                      collapsed: false,
                  }))
                : [blankScene()],
        equipment: {
            ...mergeDefined(base.equipment, payload.equipment),
            items: (payload.equipment?.items ?? []).map((item) => ({
                ...mergeDefined({ id: '', name: '', use: '' }, item),
                // The id is the row's list key, so it must never be blank.
                id: item.id || uid(),
            })),
        },
        extra: {
            ...mergeDefined(base.extra, payload.extra),
            files: (payload.extra?.files ?? [])
                .map(storedFile)
                .filter((file): file is PlanFile => file !== null),
        },
    };
}

/**
 * A stored basis, as far as it can be trusted: a draft is whatever this browser
 * kept, so anything without a key is no basis at all.
 */
function hydrateBasis(
    basis: Partial<PlanBasis> | null | undefined,
): PlanBasis | null {
    if (!basis || typeof basis.token !== 'string' || basis.token === '') {
        return null;
    }

    return {
        token: basis.token,
        label: basis.label ?? basis.token,
        applied: basis.applied === true,
    };
}

/**
 * How a plan reads when it is named as the basis of a new one: its night — the
 * format, the act's own name on a shared evening, the date — and who played it.
 */
export function basisLabel(
    meta: Pick<
        PlanMeta,
        'formatName' | 'title' | 'performanceDate' | 'performer'
    >,
): string {
    const night = [meta.formatName, meta.title]
        .map((part) => part?.trim())
        .filter(Boolean)
        .join(' — ');

    const [year, month, day] = (meta.performanceDate ?? '').split('-');
    const date = year && month && day ? `${day}.${month}.${year}` : '';

    return [night, date, meta.performer?.trim()].filter(Boolean).join(' · ');
}

/**
 * A blank plan waiting to be started from the given one: nothing of it is
 * copied until a night has been picked on the first step.
 */
export function planFromBasis(token: string, label: string): Plan {
    return {
        ...blankPlan(),
        basis: { token, label, applied: false },
    };
}

/**
 * Reset a plan's content (sound, scenes, equipment, extra) to a blank slate
 * while leaving its performance meta untouched — used when starting a fresh
 * plan for the selected performance. A blank plan was copied from nothing.
 */
export function resetPlanContent(plan: Plan): void {
    const blank = blankPlan();

    plan.sound = blank.sound;
    plan.scenes = blank.scenes;
    plan.equipment = blank.equipment;
    plan.extra = blank.extra;
    plan.copiedFrom = null;
}

/**
 * Copy the content from a source plan onto the current one, keeping the
 * selected performance meta. Files come from the copy endpoint as freshly
 * staged duplicates (their own handles), so they carry across as-is. The
 * source's key is kept, so the first save can record where the plan came from.
 */
export function applyPlanContent(plan: Plan, source: Partial<Plan>): void {
    const hydrated = hydratePlan(source);

    plan.sound = hydrated.sound;
    plan.scenes = hydrated.scenes;
    plan.equipment = hydrated.equipment;
    plan.extra = hydrated.extra;
    plan.copiedFrom = source.token ?? null;
}
