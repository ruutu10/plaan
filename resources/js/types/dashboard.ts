/** The next performance still to be played. */
export type UpcomingFormat = {
    formatName: string;
    /** The format's own screen, or null when the reader may not open it. */
    formatUrl: string | null;
    /** The performance's own screen, or null when the reader may not open it. */
    performanceUrl: string | null;
    teamName: string | null;
    /** Where it is played; null means the house's own room. */
    location: string | null;
    /** ISO 8601 UTC instant the performance starts at. */
    startsAt: string;
};

/** What the house still has ahead of it, and how ready it is for it. */
export type UpcomingSummary = {
    /** Performances that have not started yet. */
    performances: number;
    /**
     * Those of them within `planExpectedWithinDays` that nobody has handed a
     * technical plan in for. Nothing is expected of the nights further out.
     */
    missingPlans: number;
    /**
     * How near a performance has to be before its technical plan is expected
     * at all.
     */
    planExpectedWithinDays: number;
    next: UpcomingFormat | null;
};

/** One job the reader holds on a night they are staffed for. */
export type StaffedRole = {
    role: string;
    /** How the role is named on the staff list. */
    label: string;
};

/**
 * A night the reader has a job on, as their own strip of the bill lists it.
 * `roles` names every job they hold there — a person can hold more than one.
 */
export type StaffedPerformance = {
    id: number;
    formatName: string;
    /** The format's own screen, or null when the reader may not open it. */
    formatUrl: string | null;
    /** The performance's own screen, or null when the reader may not open it. */
    performanceUrl: string | null;
    /** The act's own name, on an evening several groups share. */
    title: string | null;
    location: string | null;
    teamName: string | null;
    /** ISO 8601 UTC instant the performance starts at. */
    startsAt: string;
    roles: StaffedRole[];
};

/**
 * The reader's own place on the bill: the last few nights they worked and the
 * next few they are down for, each side oldest first.
 */
export type OwnBill = {
    past: StaffedPerformance[];
    upcoming: StaffedPerformance[];
};

/**
 * One technical plan handed in for a performance on today's bill. A plan the
 * reader may not open still appears, but carries nothing beyond the fact that
 * it exists — `visible` is false and everything identifying it is null.
 */
export type TodaysPlan = {
    visible: boolean;
    token: string | null;
    /** The plan's own page, or null when the reader may not open it. */
    url: string | null;
    status: string | null;
    statusLabel: string;
    submittedBy: string | null;
};

/** A performance the house is playing today, and the plans written for it. */
export type TodaysPerformance = {
    id: number;
    formatName: string;
    /** The format's own screen, or null when the reader may not open it. */
    formatUrl: string | null;
    /** The performance's own screen, or null when the reader may not open it. */
    performanceUrl: string | null;
    /** The act's own name, on an evening several groups share. */
    title: string | null;
    location: string | null;
    teamName: string | null;
    /** ISO 8601 UTC instant the performance starts at. */
    startsAt: string;
    /**
     * The plan wizard with this night already chosen, or null once the wizard
     * would no longer take it (a draft, or a curtain already up).
     */
    newPlanUrl: string | null;
    /** Empty when nobody has handed a plan in for this performance. */
    plans: TodaysPlan[];
};
