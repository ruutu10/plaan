import { describe, expect, it } from 'vitest';
import { blankPlan } from './plan';
import {
    hasUnsavedChanges,
    hasUploadsInFlight,
    leavesPage,
} from './unsavedChanges';

describe('hasUnsavedChanges', () => {
    const saved = { editable: true, uploading: false };

    it('counts a plan never saved as unsaved, whatever is on it', () => {
        expect(
            hasUnsavedChanges({
                ...saved,
                savedFingerprint: null,
                currentFingerprint: '{}',
            }),
        ).toBe(true);
    });

    it('is clear when the screen matches the last save', () => {
        expect(
            hasUnsavedChanges({
                ...saved,
                savedFingerprint: '{"a":1}',
                currentFingerprint: '{"a":1}',
            }),
        ).toBe(false);
    });

    it('notices an edit since the last save', () => {
        expect(
            hasUnsavedChanges({
                ...saved,
                savedFingerprint: '{"a":1}',
                currentFingerprint: '{"a":2}',
            }),
        ).toBe(true);
    });

    it('counts a file still uploading as unsaved', () => {
        expect(
            hasUnsavedChanges({
                editable: true,
                uploading: true,
                savedFingerprint: '{"a":1}',
                currentFingerprint: '{"a":1}',
            }),
        ).toBe(true);
    });

    it('never warns somebody who may not change the plan', () => {
        expect(
            hasUnsavedChanges({
                editable: false,
                uploading: true,
                savedFingerprint: null,
                currentFingerprint: '{"a":2}',
            }),
        ).toBe(false);
    });
});

describe('hasUploadsInFlight', () => {
    it('is false for a plan with nothing going up', () => {
        expect(hasUploadsInFlight(blankPlan())).toBe(false);
    });

    it('notices an attachment still uploading', () => {
        const plan = blankPlan();

        plan.extra.files = [
            { id: 'a', name: 'a.pdf', size: 1, status: 'uploading' },
        ];

        expect(hasUploadsInFlight(plan)).toBe(true);
    });

    it('notices a scene cue still uploading', () => {
        const plan = blankPlan();

        plan.scenes[0].sounds = [
            {
                id: 'heli-1',
                url: '',
                file: { id: 'b', name: 'b.mp3', size: 1, status: 'uploading' },
            },
        ];

        expect(hasUploadsInFlight(plan)).toBe(true);
    });

    it('does not count a failed upload, which no save would carry anyway', () => {
        const plan = blankPlan();

        plan.extra.files = [
            { id: 'c', name: 'c.pdf', size: 1, status: 'error' },
        ];

        expect(hasUploadsInFlight(plan)).toBe(false);
    });
});

describe('leavesPage', () => {
    const here = '/tehnikaplaan/p/R10-2026-ABC';
    const to = (path: string, prefetch = false) => ({
        url: new URL(path, 'https://plaan.test'),
        prefetch,
    });

    it('counts a visit to another address as leaving', () => {
        expect(leavesPage(to('/tehnikaplaanid'), here)).toBe(true);
    });

    it('does not count a prefetch on hover', () => {
        expect(leavesPage(to('/tehnikaplaanid', true), here)).toBe(false);
    });

    it('does not count reloading the plan in place', () => {
        expect(leavesPage(to(`${here}?tab=1`), here)).toBe(false);
    });
});
