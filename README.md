# plaan

A Laravel web app that helps theatre tech teams collect and manage the technical
needs of a production.

Performers fill in a guided wizard describing their sound,
scenes, equipment and other requirements; the result is a shareable **technical
plan** the tech crew can review, comment on and prepare against.

Very opinionated and specific to one theatre.

## Features

- **Technical plan wizard** — a step-by-step form for sound, scenes, equipment and
  notes, with file attachments.
- **Shareable plans** — every plan gets a stable token and a public link
  (`/tehnikaplaan/p/{token}`) that can be shared without an account.
- **AI review** — plans can be run through an automated review pass before submission.
- **Teams** — authenticated crew members belong to teams, with invitations and
  per-team dashboards.

## Tech stack

- **Backend:** Laravel 13, PHP 8.3+
- **Frontend:** Inertia v3 + Vue 3, Tailwind CSS v4
- **Auth:** Laravel Fortify
- **Files:** Spatie Media Library
- **Tooling:** Vite, Pint, Larastan, PHPUnit, Laravel Sail

## Local development

Requirements: Docker (for Sail) and Node.js.

```bash
composer install
cp .env.example .env
php artisan key:generate

./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed

./vendor/bin/sail artisan queue:work &

npm install
npm run dev &
```

The app is then available from http://localhost

In the local environment, the seeders create a development account:
`dev@ruutu10.ee` / `password`. It holds the staff, technician and developer
roles, so it can open every admin screen and impersonate other accounts. To
recreate it on an already-seeded database, run
`./vendor/bin/sail artisan db:seed --class=LocalUserSeeder`.

### Browser access for Claude Code

To let Claude Code drive the running dev app in a browser (click through
flows, read the console), add the Playwright MCP server and install Chromium
on the host:

```bash
claude mcp add playwright -- npx @playwright/mcp@latest
npx playwright install chromium
```

Restart the Claude Code session so it loads the new tools. Sail must be
running, because the browser opens http://localhost. Claude signs in with the
development account above. The MCP writes page snapshots and console logs to
`.playwright-mcp/`, which is gitignored.

## Testing & quality

```bash
composer test          # lint + static analysis + PHPUnit
./vendor/bin/pint      # format PHP
./vendor/bin/sail artisan test --compact
```

### Browser tests

Browser tests use [Laravel Dusk](https://laravel.com/docs/dusk) and live in
`tests/Browser`. They run against built assets, so stop `npm run dev` first:

```bash
npm run build
./vendor/bin/sail dusk
```

While they run, `.env` is swapped for `.env.dusk.local` and the app uses its
own SQLite database (`database/dusk.sqlite`). CI runs them in the `browser`
job; on failure, screenshots and console logs are attached to the run. See
[ADR 0007](docs/adr/0007-browser-tests-with-dusk.md) for why they are set up
this way.

## License

MIT License

Copyright (c) 2026 Ando Roots

AI disclosure: large parts of this application were written-by or contributed-to by
LLM-s (with human oversight).
