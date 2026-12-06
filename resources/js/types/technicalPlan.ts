export interface Scene {
    id: string;
    name: string;
    light: string;
    /** The scene's cues, in the order they are played. */
    sounds: SceneSound[];
    /**
     * How the scene's sound is used, in the performer's own words. One field
     * for the whole scene — the cues themselves carry no description.
     */
    sound: string;
    notes: string;
    /**
     * How many minutes the interval lasts, when this entry is the break
     * between two halves of the show rather than a scene. Null on an ordinary
     * scene — see {@link isIntermission}. An interval is stored as a scene
     * because that is what keeps it in its place in the running order; it
     * carries no cues of its own, and it is not one of the numbered scenes.
     */
    intermission: number | null;
    /**
     * How long the part of the show this interval *ends* runs, in minutes.
     * Only an interval carries it, and only when its author said — the part
     * that closes the show is never asked, because it is what is left of the
     * evening once every other part and interval is taken off. Null everywhere
     * else. See `showParts()` in the wizard's own `intermissions.ts`.
     */
    actMinutes: number | null;
    collapsed?: boolean;
}

/**
 * One cue: either a link or an uploaded file, never both and never neither.
 * The same file may appear on several scenes — reusing a sting is the point of
 * the picker — so a handle is not a scene's to own.
 */
export interface SceneSound {
    /** Client-side row key, stable across reorders. */
    id: string;
    /** Link to the sound — empty when this entry is an uploaded file. */
    url: string;
    /** The uploaded file — null when this entry is a link. */
    file: PlanFile | null;
}

/**
 * A sound file the performer already has on one of their other plans, offered
 * in the "pick one you have uploaded" step. Picking it copies the file, so `id`
 * names the source rather than the handle this plan will end up carrying.
 */
export interface ReusableSound {
    id: string;
    name: string;
    size: number;
    /** Streams the source file, so it can be auditioned before it is picked. */
    url: string;
    planToken: string | null;
    planLabel: string;
    performanceDate: string | null;
}

export interface EquipItem {
    id: string;
    name: string;
    use: string;
}

export interface PlanFile {
    /** Server-side handle (media UUID) once the upload has finished. */
    id: string;
    name: string;
    size: number;
    /** Streams the file inline (opens in a new browser tab). */
    url?: string;
    /** Forces a download under the original file name. */
    downloadUrl?: string;
    status?: 'uploading' | 'ready' | 'error';
    /** Client-only key used to track a file while it is still uploading. */
    tempKey?: string;
    error?: string;
}

export interface PlanMeta {
    /**
     * The performance the plan is for. Null only until one has been picked —
     * every saved plan names one, the stand-in performance included.
     */
    performanceId: number | null;
    /**
     * The performance's own admin screen, or null when this reader may not
     * open it. Set by the server only; a night picked in the wizard has none
     * until the plan is loaded again.
     */
    performanceUrl: string | null;
    performer: string;
    formatName: string;
    /**
     * The act's own name on an evening several groups share; empty when the
     * night goes by the format's name alone.
     */
    title: string;
    performanceDate: string;
    /** Curtain-up as "19:00", on the venue's clock. */
    startTime: string;
    /** Where it is played; empty means the house's own room. */
    location: string;
    duration: number | null;
    description: string;
    /**
     * Who runs sound and light that night, by name, as the Planka import last
     * read it off the card. Empty until somebody has signed on — see
     * `App\Models\Performance::technicians()`.
     */
    technicians: string[];
}

export interface PriorPlan {
    /** Token of a past submitted plan that can seed a new one. */
    token: string;
    /** Human label distinguishing the plan (the past performance's date, and its title when it has one). */
    label: string;
    /** Who handed the plan in, when that was not the user themselves. */
    author: string | null;
}

export interface UpcomingPerformance {
    id: number;
    performer: string;
    formatName: string;
    /**
     * The act's own name, when the evening is shared and the format's name alone
     * would leave several identical rows to choose between.
     */
    title: string | null;
    location: string | null;
    /** ISO date (YYYY-MM-DD), on the venue's clock. */
    performanceDate: string;
    /** Curtain-up as "19:00", on the venue's clock. */
    startTime: string;
    duration: number | null;
    description: string;
    /**
     * Whether a technical plan is expected for this night at all. False for the
     * formats that run themselves; the row says so, and a plan handed in anyway
     * is taken just the same.
     */
    technicalPlanMandatory: boolean;
    /** Who runs sound and light that night, by name; empty when nobody has signed on. */
    technicians: string[];
    /** Plans handed in for other performances of the same format, by the user or their teams. */
    priorPlans: PriorPlan[];
}

export interface PlanSound {
    micsMode: 'no' | 'yes';
    micsDetail: string;
    musicianMode: 'no' | 'yes';
    musicianDetail: string;
}

export interface PlanEquipment {
    items: EquipItem[];
    smoke: 'no' | 'yes';
    suggestions: 'yes' | 'no';
    suggestNote: string;
}

export interface PlanExtra {
    notes: string;
    files: PlanFile[];
}

/**
 * A plan a new one is to be started from, picked on that plan's own page.
 * Its content is copied in once the new plan's night has been chosen.
 */
export interface PlanBasis {
    token: string;
    /** How the plan reads on the first step: its night and the act's name. */
    label: string;
    /** Whether its content has been copied in yet. */
    applied: boolean;
}

export interface Plan {
    token: string | null;
    status: string;
    /**
     * Which save of its content the plan is at, counted from 1. Null while it
     * has never been saved.
     */
    revision: number | null;
    submittedAt: string | null;
    /**
     * The email of whoever handed the plan in — the document's contact, shown
     * to every reader alike. Null while the plan is still being written (it has
     * no author yet) and for a guest on a share link, who is not given it.
     */
    authorEmail: string | null;
    /**
     * The key of the plan whose copy this one was started from, for as long as
     * it has never been saved — the first save records it as the plan's source.
     * Null for a plan started blank, and for one loaded from the server.
     */
    copiedFrom: string | null;
    /**
     * A plan chosen with "Kasuta põhjana uues plaanis" to start this one from.
     * Waits on the first step for a night to be picked, and is gone once the
     * new plan is saved. Null when the plan was not started that way.
     */
    basis: PlanBasis | null;
    meta: PlanMeta;
    sound: PlanSound;
    scenes: Scene[];
    equipment: PlanEquipment;
    extra: PlanExtra;
}

/**
 * A plan rendered as the document the reader sees: every value already turned
 * into its final string. Produced by `presentPlan()` for the review page, the
 * printout and the technician's playback view, and by `App\Http\Resources\
 * PlanDocument` for the mail. The two shapes are held together by
 * `tests/fixtures/plan-document.json`.
 */
export interface PlanDocumentScene {
    /** Zero on an interval, which is not one of the numbered scenes. */
    num: number;
    name: string;
    light: string;
    sounds: PlanDocumentSound[];
    /** Empty when the cues already say it; an em dash when there is no sound at all. */
    soundText: string;
    notes: string;
    /**
     * Minutes the interval lasts, or zero on an ordinary scene. A row with
     * minutes on it is the break between two halves of the show: its `name`
     * carries the whole label and its other fields are empty, so a reader
     * renders it as one line across the table.
     */
    intermission: number;
    /**
     * The part of the show this row opens, its length included ("1. vaatus —
     * 25 min"). Empty on every other row, and on every row of a show that is
     * not played in parts, so a reader draws one heading per part.
     */
    actLabel: string;
}

/** One cue as the reader sees it: a named file, or a bare link. */
export interface PlanDocumentSound {
    file: PlanDocumentFile | null;
    url: string;
}

export interface PlanDocumentFile {
    name: string;
    sizeLabel: string;
    url?: string | null;
    downloadUrl?: string | null;
}

export interface PlanDocument {
    token: string | null;
    statusLabel: string;
    /** "Versioon N", or "Salvestamata" for a plan never saved. */
    revisionLabel: string;
    formatName: string;
    performer: string;
    contact: string;
    performanceDate: string;
    startTime: string;
    location: string;
    durationLabel: string;
    description: string;
    /**
     * The night's technicians by name, on one line — or, when nobody has
     * signed on yet, the sentence saying so rather than an em dash.
     */
    techniciansLine: string;
    micsSummary: string;
    musicianSummary: string;
    scenes: PlanDocumentScene[];
    equipmentItems: { name: string; use: string }[];
    smokeSummary: string;
    suggestionsLine: string;
    notes: string;
    files: PlanDocumentFile[];
}

export interface WizardConfig {
    deadlineHours: number;
    techEmail: string;
    /** Lower-case file extensions the server accepts, from config/media-library.php. */
    allowedExtensions: string[];
    /** The subset of the above a scene's sound file may use. */
    soundExtensions: string[];
    /** Maximum accepted upload size in bytes. */
    maxFileSize: number;
    /** How many cues one scene may carry, per the server's own rules. */
    maxSoundsPerScene: number;
    /** How long a cue's link may be, per the server's own rules. */
    maxSoundUrlLength: number;
    /** The longest interval the server will store, in minutes. */
    maxIntermissionMinutes: number;
    /** The longest one part of a show may run, in minutes. */
    maxActMinutes: number;
    /**
     * Venue names whose halls cannot take smoke, from
     * `config/technical_plan.php` — see {@link isSmokeAllowedAt}.
     */
    smokeNotPossible: string[];
}

export interface LookupResult {
    token: string;
    title: string;
    sub: string;
}

/** One row of the technical crew's overview of every plan in the house. */
export interface AdminPlanRow {
    token: string;
    formatName: string | null;
    /** The format's own screen, or null when the reader may not open it. */
    formatUrl: string | null;
    teamName: string | null;
    /** The night the plan is filed under. Null once it has been put aside. */
    performanceId: number | null;
    /** What is played that night, e.g. "Festival 2026 — Märtu10". */
    performanceName: string | null;
    /** The act's own name for the night, apart from the format's. */
    performanceTitle: string | null;
    /** The performance's own screen, or null when the reader may not open it. */
    performanceUrl: string | null;
    /** Null for a plan with no night of its own. */
    performanceLocation: string | null;
    /** ISO 8601 UTC instant the performance starts at, if the plan names one. */
    performanceStartsAt: string | null;
    /** Who runs sound and light that night, by name; empty when nobody has signed on. */
    technicians: string[];
    submittedBy: string | null;
    submittedByEmail: string | null;
    status: string;
    statusLabel: string;
    /** Which save of its content the plan is at, counted from 1. */
    revision: number;
    /** ISO 8601 UTC instant. */
    submittedAt: string | null;
    /** When a technician approved the plan; null while it is unapproved. */
    approvedAt: string | null;
    /** Public link opening the plan itself. */
    url: string;
}

/**
 * What a plan's details page needs to offer a link that downloads its night's
 * video with no login.
 */
export interface RecordingDownloadOffer {
    performanceId: number;
    /** How many days a link made now stays good for. */
    lifetimeDays: number;
}

/**
 * The night a download page offers the video of. Public to whoever holds the
 * link, so it carries no more than the letter announcing the video does.
 */
export interface RecordingDownloadPerformance {
    formatName: string;
    performer: string;
    date: string;
    startTime: string;
    location: string | null;
}

/** How a download link came to be: mailed to its holder, or copied by them. */
export type RecordingDownloadLinkSource = 'email' | 'copied';

/** One status a plan may be moved to, offered to a picker. */
export interface StatusOption {
    value: string;
    label: string;
}

/** One night a plan may be filed under, offered to a picker. */
export interface PerformanceOption {
    value: number;
    label: string;
}

/**
 * One remark in a plan's conversation, as the overview page shows it. No
 * address travels with it — the thread opens to anyone holding the plan's
 * share link, and a link is not what hands out an e-mail address.
 */
export interface PlanComment {
    id: number;
    /** The remark as it was written — markdown, shown raw where the rendering would be noise. */
    body: string;
    /** The same remark rendered to HTML on the server, safe to hand to `v-html`. */
    bodyHtml: string;
    /** Who signed it: an account's current name, or the name the technician AI writes under. */
    authorName: string;
    /** Whether the crew running the formats wrote it, rather than the performer's side. */
    fromTechnicalTeam: boolean;
    /** ISO 8601 UTC instant. */
    createdAt: string | null;
    /**
     * Whether this reader may take it off the plan — their own comment, or any
     * of them for the crew. The server's answer, not the browser's guess.
     */
    canDelete: boolean;
}
