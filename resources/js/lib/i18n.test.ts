import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { i18n, messages, t } from './i18n';

const root = join(__dirname, '..');

function sourceFiles(dir: string): string[] {
    return readdirSync(dir).flatMap((entry) => {
        const path = join(dir, entry);

        if (statSync(path).isDirectory()) {
            return ['actions', 'routes', 'wayfinder', 'locales'].includes(entry)
                ? []
                : sourceFiles(path);
        }

        return /\.(vue|ts)$/.test(entry) && !entry.endsWith('.test.ts')
            ? [path]
            : [];
    });
}

function leaves(tree: unknown, prefix = ''): string[] {
    if (typeof tree !== 'object' || tree === null) {
        return [prefix];
    }

    return Object.entries(tree).flatMap(([key, value]) =>
        leaves(value, prefix ? `${prefix}.${key}` : key),
    );
}

/** Every literal key handed to `t`, `$t` or `<i18n-t keypath>` in the source. */
function usedKeys(): { key: string; file: string }[] {
    const pattern =
        /(?:\$t|\bt)\(\s*'([a-zA-Z][\w.]*)'|keypath="([a-zA-Z][\w.]*)"/g;

    return sourceFiles(root).flatMap((file) =>
        [...readFileSync(file, 'utf8').matchAll(pattern)].map((match) => ({
            key: match[1] ?? match[2],
            file: relative(root, file),
        })),
    );
}

describe('interface text', () => {
    afterEach(() => vi.restoreAllMocks());

    it('has a message for every key the code asks for', () => {
        const missing = usedKeys().filter(
            ({ key }) => !i18n.global.te(key, 'et'),
        );

        expect(missing).toEqual([]);
    });

    it('compiles every message without a warning', () => {
        const warn = vi.spyOn(console, 'warn').mockImplementation(() => {});
        const error = vi.spyOn(console, 'error').mockImplementation(() => {});

        for (const key of leaves(messages)) {
            expect(() => t(key), key).not.toThrow();
        }

        expect(warn).not.toHaveBeenCalled();
        expect(error).not.toHaveBeenCalled();
    });

    it('fills in named values', () => {
        expect(t('nav.stopImpersonating', { name: 'Mari' })).toBe(
            'Tagasi oma kontole (Mari)',
        );
    });

    it('keeps a literal at sign in an escaped message', () => {
        expect(t('common.fields.emailPlaceholder')).toBe('nimi@näide.ee');
    });
});
