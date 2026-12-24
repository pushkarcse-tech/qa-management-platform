# QA Bug Ticketing & Collaboration System

Internal web application for QA teams, developers, project managers, and administrators to track the full software defect lifecycle across multiple projects in a single organization.

## Status

**Current phase:** Batch 1 (Phases A–D: QA Manager role consolidation, Test Case Management, Test Execution, and Ticket Integration) implemented on `feature/phase-1-foundation-identity` (55/55 tests passing). Batch 2 (Approval Workflow, Project Chat, Final Integration) is planned and not yet started.

Implemented in Phase 1:
- **Laravel Fortify** (`v1.45.0`) email/password login, password reset, profile/password update, login throttling, session invalidation (120-min idle timeout, 12-char min password, **no public registration**, **no mandatory 2FA**).
- **Livewire** (`v4.4.13`) interactive admin interfaces for Users & Invitations, Role/Permission Overview, and Audit Logs.
- **Spatie Laravel Permission** (`8.6.6`) with `teams => true`, `project_id` foreign key, custom `ProjectScopeResolver` (`GLOBAL_SCOPE_ID = 0`), and `PermissionScopeService` enforcing **D-04** and **D-05** (exact 8 enumerated, audited global Super Admin bypass permissions).
- **Admin email invitations** (`72h`, single-use, SHA-256 hashed tokens, email verified on acceptance).
- **Account lifecycle** (active/deactivated, immediate mid-session revocation) and append-only **`audit_logs`** with secret redaction and request correlation IDs.
- **Interactive bootstrap command:** `php artisan app:create-super-admin`.
- **Phase 2 — Projects & Scoped Access:** Archive-only projects (`D-25`), D-18 default severities/priorities/environments (`Asia/Kolkata` display, UTC storage), `project_members` lifecycle (`D-26` immediate role & access revocation), strict `D-05` separation (`project.member.manage` grants membership screen only, never project overview/content), and interactive D-05-guarded Permission Matrix UI (`/admin/roles`).

Later-phase modules (tickets, workflows, chat, releases, analytics) have **not** been implemented yet.

## Confirmed Stack

- **Framework:** Laravel 13 (`13.49.0`)
- **Runtime:** PHP `8.4` (`8.4.29` via Laravel Herd)
- **Database:** MySQL 8 (`8.0.40`, `InnoDB`, `utf8mb4`)
- **Auth / RBAC / UI:** Fortify `v1.45.0`, Spatie Permission `8.6.6`, Livewire `v4.4.13`, Blade + Tailwind CSS v4 + Vite 8 (build with Herd's `arm64` Node `v26.15.1` — `/usr/local/bin/node` `v22.11.0` x86_64 is too old for Vite 8)
- **Notifications (v1):** In-app + email (browser push deferred)
- **Group Discussions (v1):** Simple plain-text messaging with polling (deferred to Phase 5)
- **Local Site:** `http://qa-bug-collaboration.test` (linked via Laravel Herd)
- **Hosting:** Deferred until deployment planning

## Local Setup

1. Ensure `.env` has your local `DB_PASSWORD` for the `qa_app` MySQL user (never commit `.env`).
2. Run database migrations and seed baseline roles/permissions:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan migrate
   "$HOME/Library/Application Support/Herd/bin/php84" artisan db:seed
   ```
3. Bootstrap your initial Super Admin account interactively:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan app:create-super-admin
   ```
4. Build frontend assets with Herd's Node `v26.15.1`:
   ```bash
   PATH="$HOME/Library/Application Support/Herd/config/nvm/versions/node/v26.15.1/bin:$PATH" npm run build
   ```
5. Run the test suite and formatter:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan test
   "$HOME/Library/Application Support/Herd/bin/php84" vendor/bin/pint --test
   ```
6. To deliver queued invitation emails locally, run:
   ```bash
   "$HOME/Library/Application Support/Herd/bin/php84" artisan queue:work
   ```

## Documentation

1. [`docs/DECISIONS.md`](docs/DECISIONS.md) — Confirmed product/architecture decisions and open/deferred items
2. [`docs/INDEX.md`](docs/INDEX.md) — Full project documentation inventory
3. [`docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md`](docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md) — Phased implementation plan
