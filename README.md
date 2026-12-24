# QA Bug Ticketing & Collaboration System

Internal web application for QA teams, developers, project managers, and administrators to track the full software defect lifecycle across multiple projects in a single organization.

## Status

**Current phase:** QA Management Platform — Stabilization Phase completed on `feature/phase-1-foundation-identity` (**68/68 PHPUnit tests, 528 assertions passing**, **89/89 real headless Brave/Chromium browser checks passing**, MySQL 8.0.40 verified via rolled-back E2E check, Pint passing, Vite 8 build passing). Attachments (`D-16b`), rich-text editor (`D-17`), Releases, and Analytics remain unstarted.

Implemented across Phases 1–3 & QA Restructuring (Stages 1–4):
- **Laravel Fortify** (`v1.45.0`) email/password login, password reset, profile/password update, login throttling, session invalidation (120-min idle timeout, 12-char min password, **no public registration**, **no mandatory 2FA**).
- **Livewire** (`v4.4.13`) interactive UI for Users & Invitations, Role/Permission Matrix, Audit Logs, Projects, Tickets, Test Cases, Approvals, and Project Chat.
- **Spatie Laravel Permission** (`8.6.6`) with `teams => true`, `project_id` foreign key, custom `ProjectScopeResolver` (`GLOBAL_SCOPE_ID = 0`), and `PermissionScopeService` enforcing **D-04** and **D-05** (exact 8 enumerated, audited global Super Admin bypass permissions).
- **Admin email invitations** (`72h`, single-use, SHA-256 hashed tokens, email verified on acceptance), account lifecycle (active/deactivated, immediate revocation), append-only **`audit_logs`**, and interactive **`php artisan app:create-super-admin`**.
- **Projects & Scoped Access:** Archive-only projects (`D-25`), D-18 default severities/priorities/environments (`Asia/Kolkata` display, UTC storage), `project_members` lifecycle (`D-26`), strict `D-05` separation (`project.member.manage` grants membership screen only), and D-05-guarded Permission Matrix (`/admin/roles`).
- **QA Roles & Assignments:** Active project roles **`QA Manager`** (consolidated `QA Head` + `Project Manager`) and **`QA Tester`**; legacy roles preserved without destructive deletion. Independent ticket-level and test-case-level QA Tester assignments supporting **many-to-one test cases per tester**, workload views, unassignment, and append-only history.
- **Tickets, Review & Approvals:** Ticket core (`/tickets`, `/projects/{project}/tickets/*`), `D-STATE` explicit `picked`, `D-07` no `draft` + field locking, `D-08b` `closed_invalid` reopen, `D-10` reverification reassignment, separate `review_status` (`pending_review`, `approved`, `rejected`, `needs_clarification`), immutable `ticket_approvals` (`ticket_review` vs `final_completion`), strict self-approval block, and **Approval Inbox** (`/approvals`).
- **Test Cases & Executions:** Sequential `PRJ-TC-1` test cases, append-only `test_case_history` and `test_executions` (`Pass`/`Fail`/`Blocked`, mandatory observations on Fail/Blocked), QA Manager review (`accepted`/`retest_requested`) with self-approval block, `CompleteTicketTesting` guardrail (`>= 1` accepted test case + `review_status === approved`), Project Testing Overview (`/projects/{project}/testing`), and My Test Cases (`/my-test-cases`).
- **Project Group Chat (v1):** Plain-text polling chat (`wire:poll.5s.visible`) at `/chat` and `/projects/{project}/chat`, optional same-project ticket references, append-only `chat_group_members` with `history_access_from` + `history_after_message_id` (preventing MySQL 8 same-second leakage on rejoin), and membership-period-scoped `chat_group_reads` unread cursors.
- **Role-Aware Dashboards & Navigation:** Real-data QA Manager Overview, QA Tester Workspace, admin cards, sidebar `Approvals` (permission-gated) and `Project Chat` (live unread badge), and project/ticket chat links.

Later-phase modules (attachments `D-16b`, rich-text editor `D-17`, releases, analytics, and deferred `D-CHAT-V2` features) have **not** been implemented yet.

> **Browser verification:** `chrome-devtools-mcp` requires Node `>= 22.12.0` (global Node is `v22.11.0`), so automated browser verification used Herd's Node `v26.15.1` driving headless Brave Browser `159` (`89/89` checks passed, `0` JS/console errors, `0` 5xx responses).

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
