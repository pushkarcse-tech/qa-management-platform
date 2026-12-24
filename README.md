# QA Management Platform

A full-stack **QA Bug Ticketing, Test Case Execution & Collaboration Platform** built with **Laravel 13**, **PHP 8.4**, **MySQL 8**, and **Livewire 4**. Designed for a single organization managing multiple isolated projects, the platform replaces fragmented bug sheets and chat threads with one auditable QA lifecycle — from raising a defect to independent test execution review, release readiness, and analytics.

> [!NOTE]
> **Public Demo Availability:** Temporary public evaluations may be hosted via a zero-cost **Cloudflare Quick Tunnel** (`trycloudflare.com`). Because Quick Tunnels are ephemeral and depend on the host machine remaining awake and online, a public demo URL is **not guaranteed to stay online continuously**. Demo credentials are never stored in this repository.

---

## Key Features

- **Project-Scoped Access Control:** Single organization with strict per-project isolation (`project_members`), archive-only projects, and role-based permission matrices.
- **Role Consolidation & Independent Assignments:** Clear separation between ticket-level and test-case-level QA Tester assignments, supporting many-to-one test cases per tester and real-time workload views.
- **Ticket Lifecycle & Approval Workflow:** Configurable project taxonomies (modules, severities, priorities, environments), explicit ticket states (no `draft` status, core field locking once testing begins, reopen workflow for invalid closures), separate `review_status` (`pending_review`, `approved`, `rejected`, `needs_clarification`), immutable approval records, self-approval blocks, and a dedicated **Approval Inbox**.
- **Test Case Management & Execution History:** Sequential project test case codes (`PRJ-TC-1`), append-only change history, structured execution runs (`Pass`, `Fail`, `Blocked` with mandatory observations for `Fail`/`Blocked`), independent QA Manager review (`accepted` / `retest_requested`), and completion guardrails requiring at least one test case with all cases accepted before closing a ticket.
- **Private Evidence & Rich-Text Content:** Centralized private file attachments outside the public webroot (UUID filenames, byte-level `finfo` MIME verification, download-only ZIP handling, `nosniff` and CSP sandbox headers) for Projects, Tickets, Test Executions, and Releases. Tiptap rich-text editor backed by strict server-side `symfony/html-sanitizer` allowlisting.
- **Release Management & Readiness:** Project-scoped releases (`draft` → `planned` → `in_progress` → `ready_for_release` → `released` / `cancelled`), linked ticket tracking, release artifact attachments, and live readiness summaries.
- **QA Analytics & Safe CSV Exports:** SQL-aggregated dashboards for QA Managers and QA Testers, pure-CSS visualizations, and audited, formula-safe streaming CSV exports (`/analytics/export/{report}`).
- **Project Group Chat (v1):** Polling-based team messaging per project with optional same-project ticket references and strict membership-period history isolation (removed or rejoined members cannot view messages from prior membership periods).
- **In-App Notifications & Audit Trail:** Database-backed notifications (`dedupe_key` idempotency, `DB::afterCommit` dispatch, instant revocation on member removal/project archive, zero chat-body leakage), live unread badge, and an append-only **Audit Trail** dedicated to the left sidebar.
- **Distinctive Monochrome UI:** Enterprise-ready Manga Instructional Comic-inspired light theme (Paper White, Ink Black, Charcoal, Screentone surfaces) designed with Tailwind CSS v4 for high contrast and readability on desktop and mobile.

---

## Active Roles & Responsibilities

| Role | Scope | Core Responsibilities |
|---|---|---|
| **Super Admin** | Global only (no project memberships by default) | Manage users, send single-use invitations, configure global and project-template roles/permissions, create/archive/restore projects, manage project memberships, and inspect the global Audit Trail. Does **not** receive implicit access to project tickets, attachments, releases, or private chat history. |
| **QA Manager** | Project-scoped | Review, approve, reject, or return tickets for clarification; create and assign test cases; monitor tester workload; review test executions and request retests; approve final completion and close tickets; manage project releases, attachments, analytics, and project chat. |
| **QA Tester** | Project-scoped | Raise tickets and respond to clarification requests; view assigned tickets and test cases; submit `Pass`, `Fail`, or `Blocked` executions with observations and evidence attachments; complete retests; participate in project chat. Cannot approve their own tickets or executions. |

---

## QA Workflow

```mermaid
flowchart LR
    T["1. QA Tester Raises Ticket"] --> R["2. QA Manager Reviews"]
    R -->|"Needs Clarification"| C["Tester Updates & Resubmits"]
    C --> R
    R -->|"Rejected"| X["Closed / Rejected"]
    R -->|"Approved"| TC["3. QA Manager Creates & Assigns Test Cases"]
    TC --> E["4. QA Tester Executes (Pass / Fail / Blocked + Evidence)"]
    E --> RV["5. Independent QA Manager Review"]
    RV -->|"Retest Requested"| E
    RV -->|"Accepted (All Cases)"| CL["6. Final Completion & Ticket Closed"]
    CL --> REL["7. Release Readiness & Analytics"]
```

---

## Technology Stack

- **Backend:** Laravel 13 (`13.49.0`), PHP `8.4`
- **Database:** MySQL 8 (`InnoDB`, `utf8mb4`)
- **Authentication:** Laravel Fortify (`v1.45.0`) — no public registration, no mandatory 2FA, 12-char min password, 120-min idle session timeout
- **Authorization:** Spatie Laravel Permission (`8.6.6`) with custom team/project scoping (`ProjectScopeResolver`, `GLOBAL_SCOPE_ID = 0`)
- **Frontend:** Livewire 4 (`v4.4.13`), Blade, Tailwind CSS v4, Vite 8
- **Rich Text & Sanitization:** Tiptap + `symfony/html-sanitizer` (`v8.2.2`)
- **Testing & Code Quality:** PHPUnit, Laravel Pint

---

## Screenshots

> Add real screenshots under `docs/screenshots/` and replace the placeholders below before final public showcase.

| Screen | Preview |
|---|---|
| Login | `<!-- ![Login Screen](docs/screenshots/login.png) -->` *(placeholder)* |
| Super Admin Dashboard & Audit Trail | `<!-- ![Admin Dashboard](docs/screenshots/admin-dashboard.png) -->` *(placeholder)* |
| QA Manager Approval Inbox | `<!-- ![Approval Inbox](docs/screenshots/approval-inbox.png) -->` *(placeholder)* |
| Ticket Detail, Test Cases & Evidence | `<!-- ![Ticket Detail](docs/screenshots/ticket-detail.png) -->` *(placeholder)* |
| Tester Execution & Retest View | `<!-- ![Test Execution](docs/screenshots/test-execution.png) -->` *(placeholder)* |
| Project Chat & Notifications | `<!-- ![Project Chat](docs/screenshots/project-chat.png) -->` *(placeholder)* |
| Releases & QA Analytics | `<!-- ![Analytics](docs/screenshots/analytics.png) -->` *(placeholder)* |

---

## Local Installation

### Prerequisites

- **PHP 8.4+** (with `mbstring`, `pdo_mysql`, `fileinfo`, `gd`, `intl`, `openssl`)
- **Composer 2.x**
- **Node.js 22.12+ / 24+ / 26+** (required for Vite 8)
- **MySQL 8.0+**

### Setup Steps

1. **Clone the repository and install dependencies:**
   ```bash
   git clone <repository-url> qa-bug-collaboration
   cd qa-bug-collaboration
   composer install
   npm install
   ```

2. **Create your local environment file:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` (never commit `.env`).

3. **Build frontend assets:**
   ```bash
   npm run build
   ```

4. **Start a local server** (or use Laravel Herd / Nginx / Apache):
   ```bash
   php artisan serve
   ```
   > **macOS / Laravel Herd note:** If Herd's default `php` or global `node` points to an older/different version, invoke Herd's explicit `php84` binary and Node `v22.12+` runtime.

---

## Database Setup & Migrations

1. Create a MySQL 8 database with `utf8mb4` encoding and a dedicated application user:
   ```sql
   CREATE DATABASE qa_bug_collaboration
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;

   CREATE USER '<db_user>'@'127.0.0.1' IDENTIFIED BY '<strong_password>';
   GRANT ALL PRIVILEGES ON qa_bug_collaboration.* TO '<db_user>'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```

2. Run migrations and seed default roles and permissions:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

3. Bootstrap the initial Super Admin interactively (never hardcode credentials):
   ```bash
   php artisan app:create-super-admin
   ```

4. *(Optional)* To process queued invitation emails locally:
   ```bash
   php artisan queue:work
   ```

---

## Testing & Verification

Run the automated test suite (uses SQLite in-memory by default for fast isolated runs):

```bash
php artisan test
```

Check code formatting with Laravel Pint:

```bash
vendor/bin/pint --test
```

Verify the production frontend build:

```bash
npm run build
```

Current verified baseline on `feature/phase-1-foundation-identity`: **78 / 78 PHPUnit tests passing (668 assertions)**, Laravel Pint passing, Vite 8 production build passing, and MySQL 8.0 end-to-end verification complete.

---

## Architecture Overview

```text
app/
├── Actions/          # Transactional domain workflows (Tickets, TestCases, Projects, Releases, Roles, Users, Fortify)
├── Console/          # Interactive Super Admin bootstrap command
├── Enums/            # Status, permission, role, and transition definitions
├── Http/             # Controllers (attachments, CSV exports, invitations) & middleware
├── Livewire/         # Interactive components for all modules
├── Models/           # Eloquent models with explicit relationships and casts
├── Policies/         # Server-side authorization policies (no unrestricted Gate::before)
├── Services/         # Permission scoping, AuditLogger, RichTextSanitizer, AttachmentService, ProjectChatService, QaAnalyticsService, QaNotificationService, ReleaseReadinessService
└── Support/          # ProjectScopeResolver (Spatie Permission teams sentinel = 0)
config/               # Application, database, filesystems (env-configurable private root), fortify, permission, session
database/migrations/  # 23 additive schema migrations
docs/                 # Product requirements, architecture, security, data model, roadmap, decisions, demo runbooks
resources/views/      # Blade layouts, reusable components, and Manga-themed UI templates
tests/                # Feature & E2E test suites (auth, RBAC isolation, workflows, chat, attachments, releases, analytics)
```

For full design specifications and decision records, start with:

- [`docs/INDEX.md`](docs/INDEX.md) — Documentation inventory
- [`docs/DECISIONS.md`](docs/DECISIONS.md) — Confirmed, open, and deferred architectural decisions
- [`docs/02_architecture/01_TECHNICAL_ARCHITECTURE.md`](docs/02_architecture/01_TECHNICAL_ARCHITECTURE.md) — Technical architecture
- [`docs/03_data/01_LOGICAL_DATA_MODEL.md`](docs/03_data/01_LOGICAL_DATA_MODEL.md) — Database schema & entity model
- [`docs/04_security/01_SECURITY_REQUIREMENTS.md`](docs/04_security/01_SECURITY_REQUIREMENTS.md) — Security controls
- [`docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md`](docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md) — Phased delivery roadmap
- [`docs/DEMO_DEPLOYMENT.md`](docs/DEMO_DEPLOYMENT.md) — Isolated public demo architecture (Cloudflare Quick Tunnel)
- [`docs/DEMO_OPERATIONS.md`](docs/DEMO_OPERATIONS.md) — Demo start/stop/rotation runbook
- [`docs/DEMO_SMOKE_TEST.md`](docs/DEMO_SMOKE_TEST.md) — Public HTTPS demo verification summary

---

## Security Considerations

- **No Unrestricted Admin Bypass:** Authorization uses `PermissionScopeService` and `ProjectScopeResolver` (`GLOBAL_SCOPE_ID = 0`). There is no unrestricted `Gate::before`. Super Admin global bypasses are strictly limited to an explicit 8-permission allowlist and are always audited.
- **Role Union & Project Isolation:** Users receive the union of permissions from assigned roles within the active scope; managing project membership never grants implicit access to tickets, attachments, releases, or private chat history.
- **Invite-Only Onboarding:** Public self-registration and mandatory 2FA/MFA are disabled. Invitations use single-use, SHA-256-hashed tokens that expire after 72 hours and verify email on acceptance.
- **Password & Session Policy:** Minimum 12-character passwords, 120-minute idle session timeout, `HttpOnly` + `SameSite=Lax` cookies, and `SESSION_SECURE_COOKIE=true` behind HTTPS.
- **Loopback-Only Proxy Trust:** `bootstrap/app.php` trusts forwarded headers strictly from `127.0.0.1` and `::1`.
- **File Upload Safety:** Private storage outside `public/`, randomized UUID filenames, server-side `finfo` MIME checks, strict extension allowlists/denylists, download-only ZIP handling, `X-Content-Type-Options: nosniff`, and `Content-Security-Policy: default-src 'none'; sandbox` on previews.
- **XSS & Formula-Injection Protection:** Rich-text input is sanitized server-side with `symfony/html-sanitizer`; CSV analytics exports neutralize spreadsheet formulas.
- **Chat History Isolation:** Group chat tracks membership periods (`history_access_from` + `history_after_message_id`) so removed or rejoined members cannot access messages from earlier membership periods.
- **Secrets Hygiene:** `.env`, `.env.*` (except `.env.example`), private storage directories, logs, database dumps, and local tunnel files are excluded via `.gitignore`.

---

## Author & Contributors

- **Project Author:** `<Your Name>` (`<GitHub Handle / Profile URL>`)
- **Contributors:** See repository commit history or add contributor names here.

---

## License

No open-source license file has been added yet. Please choose a license (for example MIT, Apache-2.0, or All Rights Reserved) before public distribution.
