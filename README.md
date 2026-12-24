# QA Bug Ticketing & Collaboration System

Internal web application for QA teams, developers, project managers, and administrators to track the full software defect lifecycle across multiple projects in a single organization.

## Status

**Current phase:** Phase 0 — Decisions recorded, documentation reconciled, repository initialized. Laravel 13 scaffolding is pending local installation of **PHP 8.3+**, **Composer**, and **MySQL 8** (see Phase 0 report).

No business modules (tickets, workflows, chat, releases, analytics) have been implemented yet.

## Confirmed Stack

- **Framework:** Laravel 13
- **Runtime:** PHP 8.3+ (8.4 recommended)
- **Database:** MySQL 8 (`InnoDB`, `utf8mb4`)
- **Frontend:** Blade + Livewire + Alpine.js + Tailwind CSS
- **Local Dev:** Laravel Herd + MySQL 8 (Herd Pro, DBngin, or Homebrew `mysql@8.0`/`mysql@8.4`)
- **Notifications (v1):** In-app + email (browser push deferred)
- **Group Discussions (v1):** Simple plain-text messaging with polling (no attachments, replies, mentions, reactions, or Reverb/WebSockets in v1)
- **Hosting:** Deferred until deployment planning

## Documentation

Start with:
1. [`docs/DECISIONS.md`](docs/DECISIONS.md) — Confirmed product/architecture decisions and open questions
2. [`docs/INDEX.md`](docs/INDEX.md) — Full project documentation inventory
3. [`docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md`](docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md) — Phased implementation plan
