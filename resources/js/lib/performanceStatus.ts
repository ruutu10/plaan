import { t } from '@/lib/i18n';
import type { PerformanceStatus } from '@/types';

/**
 * How each standing is named on screen: `performances.status.<value>`. Mirrors
 * `App\Enums\PerformanceStatus`; the server sends the bare value and the labels
 * live in the locale file, so the picker in the performance dialog and the
 * pills in every listing read the same.
 *
 * "Ülevaatamata" rather than "mustand" for a draft: it is the word the house
 * has been reading on these rows all along, and it says what is actually
 * being asked of whoever sees it.
 */
const STATUSES: PerformanceStatus[] = ['draft', 'upcoming', 'archived'];

/** The standing as a person reads it. */
export function performanceStatusLabel(status: PerformanceStatus): string {
    return t(`performances.status.${status}`);
}

const RANKS: Record<PerformanceStatus, number> = {
    draft: 0,
    upcoming: 1,
    archived: 2,
};

/**
 * Where the standing falls in a night's life — unreviewed, on the bill, played
 * — so a listing sorted by it reads in that order rather than by its labels.
 */
export function performanceStatusRank(status: PerformanceStatus): number {
    return RANKS[status];
}

/**
 * Whether the wizard will take this performance when a link names it: one the
 * house has vouched for and whose night is still to come. Mirrors the check in
 * `TechnicalPlanController::linkedPerformance()`, which quietly drops any other.
 */
export function acceptsNewPlan(
    performance: { status: PerformanceStatus; startsAt: string },
    now: Date = new Date(),
): boolean {
    return performance.status !== 'draft' && isStillToCome(performance, now);
}

/** Whether the performance's night has not started yet. */
export function isStillToCome(
    performance: { startsAt: string },
    now: Date = new Date(),
): boolean {
    return new Date(performance.startsAt).getTime() > now.getTime();
}

/** Every standing as a value/label pair, for the dialog's picker. */
export function performanceStatusOptions(): {
    value: PerformanceStatus;
    label: string;
}[] {
    return STATUSES.map((status) => ({
        value: status,
        label: performanceStatusLabel(status),
    }));
}
