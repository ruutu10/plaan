import type { Plan } from '@/types/technicalPlan';

/**
 * Whether any file in the plan is still on its way up. Such a file is on the
 * screen but not yet part of anything the server could store, so the plan in
 * front of the editor is ahead of the saved one for as long as it lasts.
 */
export function hasUploadsInFlight(
    plan: Pick<Plan, 'scenes' | 'extra'>,
): boolean {
    const sceneUploading = plan.scenes.some((scene) =>
        scene.sounds.some((sound) => sound.file?.status === 'uploading'),
    );

    return (
        sceneUploading ||
        plan.extra.files.some((file) => file.status === 'uploading')
    );
}

/**
 * Whether the plan on screen holds anything the server does not: the editor's
 * changes since the last save, a file still uploading, or — for a plan never
 * saved at all — everything.
 *
 * Asked by comparing what would be sent now with what was sent last, rather
 * than by noting that something was touched, so an edit undone by hand stops
 * counting. Somebody who may not change the plan never has changes of their
 * own. See docs/adr/0004-guarding-against-unsaved-plan-copies.md.
 */
export function hasUnsavedChanges(state: {
    editable: boolean;
    /** What was last saved, or null for a plan that has never been. */
    savedFingerprint: string | null;
    currentFingerprint: string;
    uploading: boolean;
}): boolean {
    if (!state.editable) {
        return false;
    }

    if (state.savedFingerprint === null) {
        return true;
    }

    return (
        state.uploading || state.currentFingerprint !== state.savedFingerprint
    );
}

/** What the editor is asked before a visit takes them off the plan. */
export const LEAVE_PROMPT =
    'Plaanis on salvestamata muudatusi. Kui lahkud, lähevad need kaotsi. Kas lahkuda?';

/**
 * Whether an in-app visit takes the editor off the plan they are on. A
 * prefetch only warms a link up on hover, and a visit to the same address
 * reloads the plan in place, which the wizard only does on purpose.
 */
export function leavesPage(
    visit: { url: URL; prefetch: boolean },
    currentPathname: string,
): boolean {
    return !visit.prefetch && visit.url.pathname !== currentPathname;
}
