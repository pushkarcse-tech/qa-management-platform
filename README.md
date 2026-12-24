# QA Bug Ticketing & Collaboration System

Internal web application for QA teams, developers, project managers, and administrators to track the full software defect lifecycle across multiple projects in a single organization.

## Status

**Current phase:** Phase 0 — Laravel 13 foundation scaffolded, Herd site linked on PHP 8.4, frontend assets built, and default tests passing. Final MySQL migration verification is waiting for the local `DB_PASSWORD` to be entered in `.env`.

No business modules (tickets, workflows, chat, releases, analytics) have been implemented yet.

## Confirmed Stack

- **Framework:** Laravel 13 (`13.49.0`)
- **Runtime:** PHP `8.4` (isolated per-site via Laravel Herd)
- **Database:** MySQL 8 (`8.0.40`, `InnoDB`, `utf8mb4`)
- **Frontend:** Blade + Tailwind CSS + Vite 8 (build with Herd's `arm64` Node `v26.15.1` — note `/usr/local/bin/node` `v22.11.0` x86_64 is too old for Vite 8)
- **Notifications (v1):** In-app + email (browser push deferred)
- **Group Discussions (v1):** Simple plain-text messaging with polling (no attachments, replies, mentions, reactions, or Reverb/WebSockets in v1)
- **Local Site:** `http://qa-bug-collaboration.test` (linked via Laravel Herd)
- **Hosting:** Deferred until deployment planning

## Local Setup (After Entering Your MySQL Password)

1. Open `.env` locally (never commit it) and fill in `DB_PASSWORD=` for the `qa_app` MySQL user.
2. Run database migrations:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan migrate
   ```
3. Run the test suite:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan test
   ```
4. If `http://qa-bug-collaboration.test` does not resolve in your browser, restart Laravel Herd so its local DNS service (`dnsmasq`) starts on `127.0.0.1:53`.

## Documentation

Start with:
1. [`docs/DECISIONS.md`](docs/DECISIONS.md) — Confirmed product/architecture decisions and open questions
2. [`docs/INDEX.md`](docs/INDEX.md) — Full project documentation inventory
3. [`docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md`](docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md) — Phased implementation plan
