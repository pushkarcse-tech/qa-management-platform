# QA Bug Ticketing & Collaboration System

Internal web application for QA teams, developers, project managers, and administrators to track the full software defect lifecycle across multiple projects in a single organization.

## Status

**Current phase:** QA Management Platform — **Complete & Ready for Deployment Preparation** on `feature/phase-1-foundation-identity` (**78/78 PHPUnit tests, 668 assertions passing**, **MySQL 8.0.40 verified**, **headless Brave/Chromium CDP browser QA passing with 0 console errors & 0 5xx**, Pint passing, Vite 8 build passing).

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
- **Role-Aware Dashboards & Navigation:** Real-data QA Manager Overview, QA Tester Workspace, admin cards, sidebar `Approvals`, `Project Chat` (live unread badge), `Analytics`, and project `Attachments`/`Releases`/`Chat` links.
- **Evidence Management & Rich Text (Batch 5 — D-16b / D-17):** Centralized private `attachments` system (`storage/app/private`, UUID filenames, server-side `finfo` MIME validation, download-only ZIP, `nosniff` + CSP sandbox headers, append-only archival) supporting Projects (20×25 MB), Tickets (5×20 MB), Test Executions (5×20 MB, independent per run/retest), and Releases (10×25 MB). Tiptap rich-text editor with mandatory server-side `symfony/html-sanitizer` (`v8.2.2`) allowlist sanitization and plain-text backward compatibility.
- **Release Management & QA Analytics (Batch 6):** Project-scoped `releases`, `release_status_history`, and `release_tickets` (`draft` → `planned` → `in_progress` → `ready_for_release` → `released`/`cancelled`), real-data `ReleaseReadinessService`, Release Artifacts reusing Batch 5 attachments, pure SQL-aggregated QA Manager & QA Tester Analytics (`/analytics`), pure-CSS charts, and audited formula-safe streaming CSV exports (`/analytics/export/{report}`).
- **In-App Notifications & Search/Filter Polish (Final Mission):** Database-backed `notifications` table (`dedupe_key` idempotency, `DB::afterCommit` dispatch, `D-26` immediate project/member revocation, zero chat-body leakage), live header `NotificationBell` (with instant Livewire event sync + `wire:poll.15s.visible`), `/notifications` inbox (`All`/`Unread`, mark read/all read), URL-synced deep-link filters + allowlisted sorting on `TicketIndex`, and search/reset across `MyTestCases` and `ApprovalInbox`.

Only deferred post-v1 items (`D-HOST`, `D-PUSH`, `D-CHAT-V2`, `D-MFA`) and open planning items (`D-18 (SLA)`, `D-19`–`D-22`) remain.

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
