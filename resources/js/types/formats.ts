/**
 * What put a record on the books: somebody typing it in, or the weekly reading
 * of the Planka board. Read-only everywhere — the screens report it, the server
 * decides it.
 */
export type CreatedBy = 'manual' | 'planka-import';

/**
 * Where a performance stands on the house's books. A draft is what the Planka
 * import registers and nobody has reviewed yet; an upcoming performance is one
 * the technical team has vouched for; an archived one has been played, which a
 * weekly job takes care of. Mirrors `App\Enums\PerformanceStatus` — the labels
 * for these live in `@/lib/performanceStatus`.
 */
export type PerformanceStatus = 'draft' | 'upcoming' | 'archived';

/**
 * What a person is to one performance — read off a card's cast and crew by the
 * Planka import, or chosen by hand — see {@link Performance.staff}.
 */
export type PerformanceStaffRole =
    | 'performer'
    | 'host'
    | 'technician'
    | 'video-operator'
    | 'photographer'
    | 'ticket-seller'
    | 'bar'
    | 'other';

/**
 * One person staffing one performance, imported from its Planka card or added
 * by hand. `id` is the person; `staffingId` is this one job of theirs, which a
 * hand-added row is removed by.
 */
export interface PerformanceStaffMember {
    id: number;
    staffingId: number;
    name: string;
    email: string;
    role: PerformanceStaffRole;
    roleLabel: string;
    /**
     * Put on the night by hand rather than read off the card. Only these can
     * be removed; the import's own come back with the next read of the card.
     */
    manuallyAdded: boolean;
}

/**
 * What the reader of a performance's details screen may do there. Its staff
 * open it to read; changing it stays with its groups and the crew.
 */
export interface PerformanceAbilities {
    /** Edit, delete, send reminders and manage staff. */
    edit: boolean;
    /** Open the format the performance belongs to. */
    openFormat: boolean;
}

/** A job somebody may be put on a performance's staff in. */
export interface PerformanceStaffRoleOption {
    value: PerformanceStaffRole;
    label: string;
}

/** One format as the management screens list and edit it. */
export interface Format {
    id: number;
    name: string;
    description: string | null;
    /**
     * Whether the house expects a technical plan for this format at all. False
     * for the nights that run themselves, which nobody is chased about a
     * missing plan for.
     */
    technicalPlanMandatory: boolean;
    /** The group whose format this is. Null only for formats nobody claimed yet. */
    teamId: number | null;
    teamName: string | null;
    /** How many dated performances hang off the format; only the listing counts them. */
    performanceCount: number | null;
    /**
     * Whether the user may correct the format itself. False for a format they only
     * reach because one of their groups plays a performance of it.
     */
    canEdit: boolean;
    /**
     * How many readings of Planka cards stand behind this format — one per card
     * that made it or added a night to it. Zero for a format entered by hand, and
     * for a user who may not read them.
     */
    reasoningLogCount: number;
    /** Whether the format was entered by hand or read off a Planka card. */
    createdBy: CreatedBy;
    /**
     * When the format was put on the books; ISO 8601 UTC instant. Null only
     * for a format the server has not saved yet.
     */
    createdAt: string | null;
}

/** What the AI made of the Planka card an imported record came from. */
export interface ClaudeReasoningLog {
    id: number;
    /** The card on the board, when the reading came from one. */
    cardId: string | null;
    cardName: string | null;
    /** That card on the board, ready to open. Null when none is configured. */
    cardUrl: string | null;
    /** One line per decision, in the model's own words. */
    notes: string[];
    /** The model's answer for the card, whole, or null for a reading kept before this was recorded. */
    rawResponse: Record<string, unknown> | null;
    /** The model's thinking before it answered, as the API summarises it, or null when it answered straight away. */
    thinking: string | null;
    /** When the card was read; ISO 8601. */
    readAt: string | null;
}

/** A group the format may be handed to, as offered by the format forms. */
export interface FormatTeamOption {
    id: number;
    name: string;
}

/**
 * Somebody a technical-plan reminder may be sent to: a member of the group
 * playing the performance, or anybody its Planka card names on the night's
 * staff — as the details endpoint offers them.
 */
export interface PerformanceReminderRecipient {
    id: number;
    name: string;
    /**
     * Whether the Planka card casts this member as an esineja that night. Those
     * are the people the reminder dialog ticks to begin with — a group is more
     * than the people on stage, and it is the people on stage who owe the plan.
     */
    staffedAsPerformer: boolean;
    /**
     * Every job the Planka card gives this person that night, as labels, the
     * stage first. Empty for a group member the card does not name.
     */
    roles: string[];
}

/** A format a new performance may be added to, as offered by the admin overview. */
export interface FormatOption {
    id: number;
    name: string;
}

/** The fields a format is written through, and what the server refused about them. */
export interface FormatFormData {
    team_id: number | null;
    name: string;
    description: string;
    technical_plan_mandatory: boolean;
}

export type FormatFieldErrors = Partial<Record<keyof FormatFormData, string>>;

/** The video of a played night, as it sits in the house's Jellyfin library. */
export interface PerformanceRecording {
    /** The address somebody pasted, which is what the field holds for correcting. */
    url: string;
    /**
     * The same episode as the library itself addresses it — what a link on a
     * screen should point at, so an oddly shaped but readable paste still
     * opens the right video. Null when no library is configured.
     */
    itemUrl: string | null;
    /**
     * Whether this reader may make a link that downloads the video with no
     * login, for themselves or to pass on.
     */
    canCreateDownloadLink: boolean;
    /** How many days a download link made now stays good for. */
    downloadLinkLifetimeDays: number;
    /**
     * The file the download fetches, as Jellyfin describes it. Null for a
     * reader who may not make a download link, or when the library did not
     * answer.
     */
    file: {
        name: string;
        /** e.g. "9.0 GB" */
        sizeLabel: string;
        /** The day it was added to the library, e.g. "04.04.2026". */
        addedOn: string | null;
    } | null;
    /**
     * When this night's details were last pushed to the library; ISO 8601 UTC
     * instant. Null while the push is still queued, or after one that failed.
     */
    syncedAt: string | null;
    /**
     * What stopped the last push, for the crew alone — a group has nothing to
     * do with the media server refusing a write. Null when the last one got
     * through, and for everybody but the crew.
     */
    syncError: string | null;
    /**
     * What happened on stage, read off the video's speech-to-text subtitles
     * or corrected by the crew. Null until one is written.
     */
    plotSummary: string | null;
    /** When the model wrote the summary; ISO 8601 UTC instant. */
    plotSummaryGeneratedAt: string | null;
    /**
     * Thematic tags written with the summary ("armastus", "kalapüük"), also
     * pushed onto the episode's Jellyfin tags. Empty until one is written.
     */
    plotTags: string[];
    /**
     * Whether there is a summary, one is still waited for (the subtitles
     * are not in yet), or the house gave up on one.
     */
    plotSummaryState: 'written' | 'waiting' | 'abandoned';
}

/** One dated performance of a format. */
export interface Performance {
    id: number;
    /** The format this is a performance of — where it opens for editing. */
    formatId: number;
    formatName: string;
    /**
     * The act's own name, for an evening several groups share. Null when the
     * format's own name already says what is played.
     */
    title: string | null;
    /**
     * Where it is played, as the board writes it. Read-only: the Planka card
     * owns it and every import rewrites it. Null when the card places the night
     * nowhere, which is why listings show a venue only when there is one.
     */
    location: string | null;
    /**
     * The group playing this performance, when it is not the format's own. Null
     * for the ordinary performance, which the format's group plays.
     */
    teamId: number | null;
    teamName: string | null;
    /**
     * ISO 8601 UTC instant the performance starts at. Split into a local date
     * and time only on the way into and out of the form — see
     * {@link PerformanceFormData}.
     */
    startsAt: string;
    /** Minutes, or null when the performance is not timed. */
    duration: number | null;
    /**
     * Where the night stands. A draft is imported and not reviewed yet, and is
     * kept out of the listing technical plans are written from until somebody
     * clears it here; an archived one has already been played.
     */
    status: PerformanceStatus;
    /** Plans written for this performance; they outlive it, without a performance. */
    technicalPlanCount: number | null;
    /**
     * How many people staff this performance, as the Planka import last read
     * them off the card. The names themselves are in `staff` below, which only
     * the performance's own page is given.
     */
    staffCount: number | null;
    /**
     * Whether the reading of the Planka card that registered this performance
     * can be read: one card, so never more than one. Zero for a performance
     * entered by hand, and for a user who may not read it.
     */
    reasoningLogCount: number;
    /** The card on the Planka board this performance was announced on. */
    plankaCardId: string | null;
    /** That card on the board, ready to open. Null when none is configured. */
    plankaCardUrl: string | null;
    /**
     * Whether this reader may have the Planka board read again for this
     * performance. False for everyone when no board is configured, which is
     * what keeps the button off the page entirely.
     */
    canReimportFromPlanka: boolean;
    /**
     * The video of this night, once somebody has said where it is. Present only
     * where the server eager-loaded it — the performance's own details page and
     * the answer to saving it, not the list a format's edit page shows.
     */
    recording?: PerformanceRecording | null;
    /**
     * Whether this reader may say where that video is. False for everyone when
     * no library is configured, which is what keeps the field off the form
     * entirely.
     */
    canLinkRecording: boolean;
    /**
     * Whether this reader may ask for the plot summary to be read off the
     * recording's subtitles again. Correcting it by hand goes with
     * `canLinkRecording`.
     */
    canRegeneratePlotSummary: boolean;
    /** Whether the performance was entered by hand or read off a Planka card. */
    createdBy: CreatedBy;
    /**
     * When the performance was put on the books; ISO 8601 UTC instant. Not
     * the date it is played — that is `startsAt` above.
     */
    createdAt: string | null;
    /**
     * When the Planka import last read this performance's card, whether on
     * its weekly run or on request; ISO 8601 UTC instant. Null for one never
     * imported.
     */
    plankaImportedAt: string | null;
    /**
     * Who staffs this performance — cast and crew alike — as imported from
     * Planka. Read-only: there is no form field that writes it. Present only
     * where the server eager-loaded it — the performance's own details page,
     * not the list a format's edit page shows.
     */
    staff?: PerformanceStaffMember[];
}

/**
 * One row of the crew's overview of every performance in the house. Narrower
 * than {@link Performance}: the overview only reads, and a performance is
 * corrected on the format it belongs to.
 */
export interface AdminPerformanceRow {
    id: number;
    /** The format the performance hangs off, which its own page is scoped to. */
    formatId: number;
    /** The performance's own page; null when this reader may not open it. */
    performanceUrl: string | null;
    formatName: string;
    /** The act's own name, for an evening several groups share. */
    title: string | null;
    location: string | null;
    /** Who plays it: the performance's own group, or the format's. */
    teamName: string | null;
    /** The technicians signed on to the night, by name. */
    technicians: string[];
    /** ISO 8601 UTC instant the performance starts at. */
    startsAt: string;
    /** Where the night stands: unreviewed, on the bill, or played. */
    status: PerformanceStatus;
    /** Whether a plan has been handed in for the night; a draft does not count. */
    hasSentTechnicalPlan: boolean;
}

/** The fields a performance is written through. */
export interface PerformanceFormData {
    /** The act's own name; empty leaves the performance under the format's. */
    title: string;
    /** The performing group; null leaves the performance to the format's own. */
    team_id: number | null;
    date: string;
    /** "19:00" on the venue's clock; empty falls back to the house's usual hour. */
    start_time: string;
    duration: number | null;
    status: PerformanceStatus;
    /** Empty for a performance that is not on the board at all. */
    planka_card_id: string;
    /**
     * Where the video of this night lives. Empty for a night with no recording,
     * and sent at all only by a reader the server says may set it.
     */
    recording_url: string;
    /**
     * The recording's plot summary, as corrected by hand. Sent only by a
     * reader who may set the link, and only for a night with a recording.
     */
    recording_plot_summary?: string;
}

export type PerformanceFieldErrors = Partial<
    Record<keyof PerformanceFormData, string>
>;
