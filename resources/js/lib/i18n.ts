import { createI18n } from 'vue-i18n';

/**
 * The shape of one locale's messages: groups nested to any depth, ending in a
 * message string. Spelled out here rather than inferred from the JSON so the
 * translator stays a plain string-keyed function.
 */
type LocaleMessage = { [key: string]: string | LocaleMessage };

/**
 * The interface's text, one JSON file per area under `resources/js/locales/et/`.
 * A file's name is its top-level key: `locales/et/plans.json` holds
 * `plans.*`. See docs/adr/0008-user-facing-text-in-language-files.md.
 */
const files = import.meta.glob<{ default: LocaleMessage }>(
    '../locales/et/*.json',
    { eager: true },
);

export const messages: LocaleMessage = Object.fromEntries(
    Object.entries(files).map(([path, file]) => [
        path.replace(/^.*\/([^/]+)\.json$/, '$1'),
        file.default,
    ]),
);

export const i18n = createI18n({
    legacy: false,
    locale: 'et',
    fallbackLocale: 'et',
    // Handed over as a flat map so the translator takes any string key; the
    // nesting is vue-i18n's to walk, and the i18n test checks every key used.
    messages: { et: messages as Record<string, string> },
});

/**
 * The translator for code outside a component's setup — plain modules such as
 * `lib/` helpers. Components use `$t` in templates or `useI18n()` in setup.
 */
export const t = i18n.global.t;

/** Whether a key has a message — for keys built from data, such as an enum value. */
export const te = i18n.global.te;
