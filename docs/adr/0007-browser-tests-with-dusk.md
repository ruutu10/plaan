# ADR 0007: Browser tests with Laravel Dusk

- **Status:** Accepted
- **Date:** 2026-12-06

## Context

The PHPUnit suite tests the server: controllers, policies, validation, mail. It can't see what happens in the browser. Several of the parts that matter most are pure Vue:

- the wizard's stepper and the step fields;
- the copy of an unsaved plan that the wizard keeps in `localStorage`;
- the login form, which reveals the password field from a script.

Breaking any of these goes unnoticed until someone clicks through by hand.

## Decision

Add browser tests with Laravel Dusk, run in GitHub Actions as a separate job alongside the PHPUnit suite.

- **Dusk, in PHP.** The tests are PHPUnit classes in `tests/Browser` that build their data with the same factories as the feature tests. `phpunit.dusk.xml` runs them; `phpunit.xml` doesn't include them.
- **A SQLite file shared by both processes.** The app under test runs in its own process, under Sail locally and under `php artisan serve` in CI. An in-memory database would give each process a separate database, so both use `database/dusk.sqlite`. This is the same engine as the rest of CI.
- **`DatabaseTruncation` between tests, keeping `roles`, `permissions` and `role_has_permissions`.** Migrations write those rows and no factory can put them back.
- **Keeping the served app offline.** `Http::preventStrayRequests()` in `Tests\TestCase` and `Mail::fake()` don't reach the served process. `.env.dusk.local` therefore blanks every external service, as `phpunit.xml` does, and sends mail to the `log` driver. `APP_ENV=testing` also keeps `CachesClaudeMessages` from building a real Anthropic client. `OfflineTest` presses the wizard's AI review button and expects the served app to answer that it has no key, so a change that gives the browser tests a real key fails there.
- **One environment file.** `.env.dusk.local` describes the environment for Sail. CI copies it to `.env` and rewrites only `APP_URL` and `DB_DATABASE`.
- **Selectors use the existing `data-test` attributes:** `Dusk::selectorHtmlAttribute('data-test')`, so `@submit-plan` matches `data-test="submit-plan"`.
- **Locally, through Sail's Selenium service** (`sail dusk`), against built assets. `Tests\DuskTestCase` stops the run when `public/hot` exists, because the Selenium browser can't reach the Vite dev server on the host.
- **In CI, the runner's own Chrome** with a matching driver from `dusk:chrome-driver --detect`, no service containers. On failure, screenshots, console logs and the Laravel logs are uploaded as artifacts and kept for 7 days.
- **Not a required check at first.** The `browser` job reports, but isn't in branch protection until it has run for about two weeks without an unexplained failure.

The first tests cover:

- password login;
- the wizard, filled step by step and submitted as a performer;
- an unsaved plan restored after a reload;
- every admin sidebar page rendering without console errors;
- the offline check.

## Consequences

- A browser test checks results through the page and the shared database. It can't assert on mail or queued jobs; feature tests keep covering those.
- Behaviour that differs between MariaDB and SQLite is as invisible here as in the rest of CI.
- Running the tests locally swaps `.env` for `.env.dusk.local` while they run. Pages Sail serves during that time use the test database.
- Adding Sail's Selenium service means every `sail up` also starts a Chromium container.

## Considered options

- **Playwright Test.** It has a better runner and tracing. But it is a second test language and runner, and its data would have to come from purpose-built seeding endpoints rather than the factories.
- **Pest's browser plugin.** It requires Pest; this project uses PHPUnit only.
- **A MariaDB service in CI.** It matches production, but adds a service container and would make the browser job differ from the PHPUnit job.
- **Running Dusk as extra steps in the existing `test` job.** That's simpler, but slows the feature tests and mixes browser failures in with theirs.
