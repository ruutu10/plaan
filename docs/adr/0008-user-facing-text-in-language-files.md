# ADR 0008: User-facing text in language files

- **Status:** Accepted
- **Date:** 2026-12-13

## Context

The interface and the mails are in Estonian. Their text was written straight into the code:

- string literals in Vue templates and TypeScript helpers;
- Blade mail templates;
- FormRequest messages, controller responses and notification subjects.

A few server strings went through `__()` with an English sentence as the key, resolved by `lang/et.json`. Most of those had no Estonian entry, so some toasts reached users in English.

With the text scattered across a few hundred files, a copy review means reading code, and the same word is spelled three ways in three places. Nothing checks that a mail and the screen say the same thing.

## Decision

All user-facing text lives in language files and is looked up by key. CLI output, log lines and AI prompts stay in the code.

**Frontend: vue-i18n, one JSON file per area.**

- Messages live in `resources/js/locales/et/<area>.json`. The file name is the top-level key: `technicalPlan.json` holds `technicalPlan.*`. Keys are camelCase.
- `resources/js/lib/i18n.ts` loads every file eagerly and installs vue-i18n in Composition mode (`legacy: false`).
- Templates use `$t('key', { param })`. Text with markup inside it, such as a `<strong>` part, uses `<i18n-t keypath>` with named slots.
- Scripts and plain modules import `t` (and `te`, for keys built from data) from `@/lib/i18n`. Because the messages load eagerly, `t` also works at module level: column definitions, breadcrumbs in `defineOptions`, constant option lists.
- Message syntax: `{name}` is a placeholder. A literal `@`, `{`, `}` or `|` must be escaped, for example `{'@'}`.
- `resources/js/lib/i18n.test.ts` checks two things:
  - every literal key passed to `t`, `$t` or `keypath` exists;
  - every message compiles without a warning.

**Backend: keyed PHP groups.**

- Messages live in `lang/et/<group>.php` and are looked up as `__('group.key')`. Keys are snake_case.
- The groups are `plans`, `performances`, `teams`, `users`, `formats`, `account`, `attachments`, `recordings`, `login`, `errors`, `notifications`, `emails` and `enums`.
- Mail subjects go in `notifications.php`, next to the notification that sends each mail. The bodies of the app's own Blade mails go in `emails.php`.
- Enum labels are keyed by the case's stored value: `__('enums.technical_plan_status.'.$this->value)`.
- In a mail template, text that wraps markup takes the markup as an escaped replacement inside `{!! !!}`. The message itself never contains HTML.
- `tests/Feature/LanguageFilesTest.php` checks that:
  - every literal `__('group.key')` or `trans_choice('group.key')` in `app/` and `resources/views/` resolves;
  - every enum case has a label.

**Estonian only, and reachable from any locale.** No English copy of the app's groups is kept. `AppServiceProvider::configureTranslations()` answers a key that is missing under another locale with the Estonian message. A queued mail or a stray `setLocale('en')` therefore still sends Estonian. Framework messages keep falling back to English as before.

`lang/et.json` keeps only translations of strings owned by the framework and its packages, such as the default mail layout. App strings no longer use sentence keys.

## Consequences

- A copy review or a terminology change is an edit to `resources/js/locales/et/` and `lang/et/`. No component or controller has to change.
- Some rules render on both sides, such as the plan document's labels: `presentPlan.ts` on the client and `App\Http\Resources\PlanDocument` on the server. Those messages now exist twice, once in `technicalPlan.json` and once in `plans.php`. `tests/fixtures/plan-document.json` still holds the two renderings together.
- Constants that held text have become methods, because a PHP constant can't call `__()`. For example, `PlanDocument::noTechnician()` and `ReviewSubmittedPlanWithAi::disclaimer()`.
- The key checks only see literal keys. A key assembled at run time, such as `` t(`technicalPlan.status.${status}`) ``, is checked only by the tests of the code that builds it.
- Values that are stored in the database stay in the code, because changing the message would orphan the stored rows. One example is the placeholder format's name, `Format::PLACEHOLDER_NAME`.
- vue-i18n is a new client dependency. All of the Estonian messages ship in the main bundle, which is fine for one locale and a few hundred messages.

## Considered options

- **Laravel's translations shared with the client** (for example via `laravel-vue-i18n`). There would be one set of files for both sides. But it adds a build plugin, and the two sides use different placeholder syntax, so the duplicated messages would still differ in form.
- **One large JSON file per side.** It's simpler to load, but harder to review and prone to merge conflicts.
- **Sentence keys in `lang/et.json`** (Laravel's JSON style). This would keep the call sites readable. But a copy edit would change the key, and the key would have to be updated everywhere it's used.
