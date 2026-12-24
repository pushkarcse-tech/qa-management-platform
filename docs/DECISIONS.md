# Confirmed Architecture & Product Decisions

**Project:** QA Bug Ticketing & Collaboration System  
**Repository path:** `~/Downloads/qa-bug-collaboration`  
**Last updated:** 2026-12-24  
**Phase:** QA Management Platform — Stages 1–4 (Assignments, Ticket Review/Approval, Project Group Chat, Role-Aware Integration) implemented on `feature/phase-1-foundation-identity`

This file is the single source of truth for owner-confirmed decisions, deferred items, and decisions still awaiting approval before later phases.

---

## 1. Confirmed Decisions

| ID | Topic | Confirmed Decision | Date |
|---|---|---|---|
| D-01 | Framework & runtime stack | Use **Laravel 13**, **PHP 8.3+**, and **MySQL 8** (`InnoDB`, `utf8mb4`). (Laravel 11 security support ended 12 March 2026; Laravel 13 security support runs through 17 March 2028.) | 2026-12-24 |
| D-02 | Organization / tenancy | **Single organization** with multiple projects. No multi-tenancy, tenant tables, or organization switching in v1. | Confirmed |
| D-03 | User onboarding | Disable public self-registration. **Admins invite users by email**, and invited users set their own password securely. | Confirmed |
| D-04 | Permission union | **Effective permissions are the union** of permissions granted by all roles assigned to a user. **No explicit deny mechanism in v1.** All permissions must still be checked server-side. | 2026-12-24 |
| D-05 | Global permission override | **Project membership is required** to access project-scoped data. **Super Admin may bypass project membership only for these explicitly enumerated global permissions:** `user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage`. **`project.member.manage` must NOT automatically grant access to project tickets, attachments, releases, or private chat history.** Every privileged bypass must be permission-specific and audited. Do not implement an unrestricted or implicit bypass. | 2026-12-24 |
| D-06 | Developer ticket visibility | **Developers can view all tickets in their assigned projects.** Viewing does not automatically grant action permissions; every action is separately permission-checked on the server. | Confirmed |
| D-07 | Ticket editable fields & `draft` status | **No `draft` status in v1.** Allow authorized edits while `open` or `pending_approval`. Lock core reproduction details once development starts (`picked` / `in_progress` / `invalid_pending_qa_decision`). Resolved and closed tickets (`resolved`, `reverification`, `closed`, `closed_invalid`) are read-only except through explicitly authorized workflows. | 2026-12-24 |
| D-08 | Invalid ticket outcome | Use a separate **`closed_invalid`** terminal ticket status (distinct from normal `closed`). | 2026-12-24 |
| D-08b | Reopening `closed_invalid` & metrics | Reopening `closed_invalid` requires **`ticket.reopen_closed`** and a **mandatory reason**. Track invalid tickets **separately from normal cycle-time metrics**. | 2026-12-24 |
| D-09 | Ticket ownership | **One primary developer owner per ticket** at a time. (Optional watchers/collaborators remain separate if needed.) | 2026-12-24 |
| D-10 | Reverification reassignment | **QA Head** may reassign reverification to another active QA member in the same project, with a **mandatory reason and audit history**. | 2026-12-24 |
| D-11 | Workflow versioning | **Pin immutable workflow versions** to approval instances. Workflow edits affect **future instances only**. | 2026-12-24 |
| D-12 | Approval completion rules | **`any-one-of`:** first approval completes the step. **`all-of`:** every assigned approver must approve. Rejection or send-back stops the step with a **mandatory comment**. Use **database transactions and row locking** for concurrent decisions. | 2026-12-24 |
| D-13 | SLA escalation & missing approvers | **Never automatically approve on timeout.** Escalate overdue approvals to configured escalation targets. Missing or inactive approvers must trigger an **explicit fallback and audit record** (never silently skip). | 2026-12-24 |
| D-14 | Chat member removal | Once removed from a group, a user **immediately loses access to all past and future messages** in that group. Enforce on the server side (not just hidden in the UI). Retained messages remain stored per retention/audit policy. | Confirmed |
| D-14b | Chat member re-added | If a removed user is later **re-added** to a chat group, they **must only see messages sent after they rejoin** (enforced via `history_access_from`). | 2026-12-24 |
| D-15 / D-16 / D-24 | Simple v1 chat scope | V1 discussion groups use **simple plain-text messaging with polling**, sender name, timestamp, basic unread indication, and optional `#PRJ-101` ticket references. **Deferred from v1:** attachments, replies/threads, `@mentions`, emoji reactions, per-message read receipts, typing indicators, message editing/soft-deletion, advanced message search, and Reverb/WebSocket servers. | 2026-12-24 |
| D-16b | Attachment allowlists & quotas | **Private storage**, random filenames, and server-side byte-level MIME verification. **Tickets:** max **5 files, 20 MB each** (`png`, `jpg`, `jpeg`, `webp`, `gif`, `pdf`, `txt`, `log`, `csv`, `json`, `mp4`, `zip`). **Releases:** max **10 files, 25 MB each** (same allowlist + non-macro `.docx`/`.xlsx`/`.pptx`). Block executables, scripts, `.html`, `.svg`, `.php`, `.sh`, `.exe`, and Office macros. **ZIP files are download-only and never extracted.** Malware scanning deferred until production planning. | 2026-12-24 |
| D-17 | Rich-text editor & sanitization | Use **Tiptap** (or an equivalent maintained editor). Mandatory server-side HTML sanitization via **`symfony/html-sanitizer`** with a strict allowlist; validate URL schemes (`http`/`https`/`mailto`) and remove unsafe HTML and event attributes. | 2026-12-24 |
| D-18 | Default severities, priorities & timezone | Store timestamps in **UTC**. Default display timezone **`Asia/Kolkata`**. Default severities: **Critical, High, Medium, Low**. Default priorities: **P1 Urgent, P2 High, P3 Normal, P4 Low**. *(Numerical SLA durations remain deferred until Phase 4 / Phase 7.)* | 2026-12-24 |
| D-STATE | `picked` modeling choice | Treat **`picked` as an explicit ticket status** (matching the state machine in `02_architecture/01_TECHNICAL_ARCHITECTURE.md`). | 2026-12-24 |
| D-PHASE1-AUTH | Phase 1 authentication & stack defaults | **Laravel Fortify** (auth), **Livewire** (interactive UI), **`spatie/laravel-permission`** (RBAC — verify Laravel 13 compatibility before install). **No public registration.** Admin-managed email invitations with **72-hour, single-use, hashed invitation tokens**; **email verification on invitation acceptance**. Minimum **12-character passwords**, **120-minute idle session timeout**, **no mandatory 2FA**. Initial admin setup via interactive **`app:create-super-admin`** command. | 2026-12-24 |
| D-23 | Notification channels | Use **in-app and email notifications** initially. Browser push notifications are deferred to a later phase. | 2026-12-24 |
| D-25 | Project deletion | **Archive projects** instead of permanently deleting them. Never cascade-delete tickets or audit history. | 2026-12-24 |
| D-26 | Project member removal | **Removing a user from a project immediately revokes access** to that project's tickets, attachments, releases, and discussion groups. | 2026-12-24 |
| D-27 | Authentication method | Email + password login. **Mandatory 2FA/MFA is not required**; keep auth compatible with optional MFA later if requested. | Confirmed |
| D-28 | Repository location | Create the project separately at `~/Downloads/qa-bug-collaboration`. Do **not** modify `~/Downloads/Greencampus`. | 2026-12-24 |
| D-29 | Local dev environment | Use **Laravel Herd** for local development (compatible with PHP 8.3/8.4 and Laravel 13), paired with **MySQL 8** (via Herd Pro or free DBngin / Homebrew `mysql@8.0`/`mysql@8.4`). | 2026-12-24 |

---

## 2. Explicitly Deferred Decisions

| ID | Topic | Status | Target Phase |
|---|---|---|---|
| D-HOST | Production hosting provider & queue/cache/storage infrastructure | Deferred until deployment planning. Local development uses database queue + private local disk; production sizing (Redis/Horizon, S3-compatible storage, HTTPS proxy) will be finalized before deployment. | Deployment planning / Phase 8 |
| D-PUSH | Browser push notifications | Deferred (in-app + email first). | Post-v1 |
| D-CHAT-V2 | Chat attachments, replies, mentions, reactions, per-message read receipts, editing/deletion, advanced search, Reverb/WebSockets | Deferred (v1 is plain-text + polling + simple unread cursor). | Post-v1 |
| D-MFA | Optional user-enrolled 2FA/MFA | Deferred; not mandatory in v1. | Post-v1 |

---

## 3. Open Decisions to Confirm Before Their Respective Phases

These do not block Phase 0 setup, but must be confirmed before coding the phase that depends on them:

| ID | Topic | Recommended Default | Needed Before |
|---|---|---|---|
| D-18 (SLA) | Numerical SLA durations & business calendar | Define per-severity / approval timeout hours when building workflows and analytics | Phase 4 / Phase 7 |
| D-19 / D-20 | Analytics formulas & 3-month baseline | Document exact numerator/denominator and cohort window rules; establish baseline manually or by import | Phase 7 |
| D-21 | Export scope & audit | Export only authorized rows/fields; record every CSV/Excel/PDF export in `audit_logs` | Phase 7 |
| D-22 | Data retention schedule | Define retention durations for audit logs, chat messages, and uploaded files | Before production |

---

## 4. Documentation Reconciliation Log (2026-12-24)

Reconciled stale references across the copied project pack under `docs/` without changing any confirmed product requirements:

- `README_FIRST.md`: Updated to reflect confirmed Laravel 13 + PHP 8.3+ + MySQL 8 stack and `docs/` location inside `qa-bug-collaboration`.
- `INDEX.md`: Added `DECISIONS.md`.
- `01_product/01_PRODUCT_REQUIREMENTS.md`: Aligned §5.4 (single primary owner, `closed_invalid` status), §5.6 (re-added member sees only post-rejoin messages, polling in v1), and §5.7 (removed v1 "Group mention" notification wording).
- `01_product/02_GAP_ANALYSIS_AND_DECISIONS.md`: Marked confirmed decisions (D-01, D-08, D-09, D-14/D-14b, D-15, D-16, D-23, D-24, D-25, project removal, deferred hosting).
- `02_architecture/01_TECHNICAL_ARCHITECTURE.md`: Aligned stack table (polling for v1 chat, Reverb deferred), Chat module boundaries, concurrency section, and deployment diagram; confirmed `closed_invalid` and project revocation.
- `03_data/01_LOGICAL_DATA_MODEL.md`: Added `user_invitations` and `saved_ticket_filters`; replaced deferred v1 chat attachment/read/reaction/reply tables with a simple `chat_group_reads` cursor table; clarified `history_access_from` for re-added members; noted `closed_invalid` and archive-only projects; noted `project_members` revocation.
- `04_security/01_SECURITY_REQUIREMENTS.md`: Aligned chat/realtime rules to v1 polling + re-add cutoff + project member removal revoking tickets, attachments, releases, and groups.
- `05_delivery/01_IMPLEMENTATION_ROADMAP.md`: Aligned Phase 5 to simple plain-text v1 chat with polling, basic unread indicator, ticket references, and re-add history cutoff.
- `05_delivery/02_TEST_STRATEGY_AND_ACCEPTANCE.md`: Aligned Journey F to simple v1 chat (removed mentions/attachments; added re-added member cutoff and project removal checks).
- `06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md`: Aligned stack rules and owner-confirmed constraints (including polling chat, re-add cutoff, `closed_invalid`, archive-only projects, and project removal revocation).
- `06_ai_agent/03_UI_DESIGN_BRIEF.md`: Aligned item 7 (simple v1 group chat) to remove deferred replies, mentions, reactions, and file previews.

### D-04 & D-05 Confirmation (2026-12-24)

- `DECISIONS.md`: Marked **D-04** (permission union, no explicit deny in v1, server-side enforcement) and **D-05** (project membership required for project-scoped data; Super Admin bypass limited to explicitly enumerated global permissions; every privileged bypass audited; no unrestricted/implicit bypass) as confirmed; removed them from the open decisions table.
- `01_product/01_PRODUCT_REQUIREMENTS.md`: Reconciled §4 and §5.2 with confirmed D-04 and D-05 rules.
- `01_product/02_GAP_ANALYSIS_AND_DECISIONS.md`: Marked D-04 and D-05 as confirmed in Table A.
- `02_architecture/01_TECHNICAL_ARCHITECTURE.md`: Reconciled Identity & Access authorization model with D-04 and D-05.
- `03_data/01_LOGICAL_DATA_MODEL.md`: Updated integrity rules for D-04 (no deny table/column in v1) and D-05 (enumerated, audited Super Admin bypass).
- `04_security/01_SECURITY_REQUIREMENTS.md`: Replaced pending D-04/D-05 sentence in §2 with the confirmed authorization rules.
- `05_delivery/01_IMPLEMENTATION_ROADMAP.md`: Added D-04/D-05 verification bullets to Phase 1 and Phase 2 tests.
- `06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md`: Added D-04 and D-05 under owner-confirmed product constraints.

### Batch Decision Confirmation (2026-12-24)

- `DECISIONS.md`: Confirmed **D-07**, **D-08b**, **D-10**, **D-11**, **D-12**, **D-13**, **D-16b**, **D-17**, **D-18** (defaults & timezone; numerical SLA durations kept open), **D-STATE**, **`D-PHASE1-AUTH`** (Fortify, Livewire, `spatie/laravel-permission`, invite/password/session rules, `app:create-super-admin`), and the **8 explicitly enumerated `D-05` global Super Admin bypass permissions** (`user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage`). Kept **D-19**, **D-20**, **D-21**, **D-22** open and **D-HOST**, **D-PUSH**, **D-CHAT-V2**, **D-MFA** deferred.
- `01_product/01_PRODUCT_REQUIREMENTS.md`: Aligned §5.1 (Phase 1 auth defaults), §5.2 (`D-05` enumerated permissions), §5.3 (defaults/timezone), §5.4 (no `draft`, edit locks, `closed_invalid` reopen, reverification reassignment, attachment quotas), §5.5 (`D-11`/`D-12`/`D-13`), and §5.8 (release attachment limits).
- `01_product/02_GAP_ANALYSIS_AND_DECISIONS.md`: Marked D-07, D-08b, D-10, D-11, D-12, D-13, D-16b, D-17, D-18 (defaults/timezone) confirmed and added D-05 enumerated list note. Kept D-19–D-22 pending.
- `02_architecture/01_TECHNICAL_ARCHITECTURE.md`: Aligned stack table (Fortify, Livewire, `spatie/laravel-permission`, Tiptap + `symfony/html-sanitizer`), D-05 enumerated list, removed `draft` status from the state machine diagram (`D-07`), and confirmed `picked` (`D-STATE`).
- `03_data/01_LOGICAL_DATA_MODEL.md`: Updated `ticket_reverifications` from optional to required (`D-10`), noted `D-07` no-`draft` status and `D-STATE` `picked`, and updated `D-05` enumerated bypass note.
- `04_security/01_SECURITY_REQUIREMENTS.md`: Updated §1 (Phase 1 auth/password/session/invite defaults), §2 (`D-05` enumerated bypass list), §3 (`symfony/html-sanitizer` + URL scheme rules), §4 (`D-16b` quotas/allowlist/ZIP rule), and §6 (`D-11`/`D-12`/`D-13`).
- `05_delivery/01_IMPLEMENTATION_ROADMAP.md`: Aligned Phase 1 (Fortify/Livewire/Spatie compatibility check, invite/session/password/`app:create-super-admin` defaults), Phase 2 (`D-18` defaults & timezone, `D-05` enumerated bypass), Phase 3 (`D-STATE`, `D-07`, `D-08b`, `D-10`, `D-16b`, `D-17`), and Phase 4 (`D-11`, `D-12`, `D-13`).
- `06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md`: Updated confirmed stack and product constraints with the 2026-12-24 approved defaults and `D-05` enumerated bypass list.

### Phase 1 Implementation Note (2026-12-24)

- Installed on PHP 8.4 / Laravel `13.49.0`: `laravel/fortify v1.45.0`, `livewire/livewire v4.4.13`, `spatie/laravel-permission 8.6.6` (0 updates, 0 removals, 0 security advisories).
- Enabled Spatie `teams => true` with `team_foreign_key => 'project_id'`, `App\Support\Permission\ProjectScopeResolver` (`GLOBAL_SCOPE_ID = 0` sentinel to avoid NULL primary keys in MySQL 8), and `App\Services\Authorization\PermissionScopeService` enforcing `D-04` and the exact 8-permission `D-05` bypass allowlist (`App\Enums\GlobalBypassPermission`).
- Updated `config/queue.php` (`database.after_commit => true`), `AGENTS.md`, `CLAUDE.md`, `README.md`, and `06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md`.
- `D-18 (SLA)`, `D-19`, `D-20`, `D-21`, and `D-22` remain open; `D-HOST`, `D-PUSH`, `D-CHAT-V2`, and `D-MFA` remain deferred.

### Phase 2 & UI Redesign Implementation Note (2026-12-24)

- **Milestone 1 (`09294ae`):** Light-theme enterprise SaaS design system (`resources/css/app.css`, 11 reusable Blade UI components under `resources/views/components/ui/`), responsive sidebar/header shell, and full redesign of auth, dashboard, account, user management, roles, and audit log screens.
- **Milestone 2 (Phase 2, `99b29ec`):** Implemented `projects`, `project_members`, `project_modules`, `project_severities`, `project_priorities`, `project_environments` (`InnoDB`, `utf8mb4_unicode_ci`, `RESTRICT` FKs), archive-only `Project` model (`D-25`), D-18 default seeding, scoped project CRUD/taxonomy/membership actions, `ProjectPolicy`, `PermissionScopeService::hasActiveProjectPermission()`, and interactive D-05-guarded Permission Matrix UI (`/admin/roles`).

### Phase 2 Acceptance Fixes & Phase 3 Ticket Core Note (2026-12-24)

- **Milestone 1 (`2ab3b4c`):** Appended `EnsureUserIsActive` to the `web` middleware group (covering Fortify profile/password endpoints), rotated `remember_token` in `ResetUserPassword`, added operation context to `project.create` bypass audit log, and tightened `ProjectIndex` metadata listing so `project.create`-only global roles cannot enumerate non-member projects.
- **Milestone 2 (Phase 3 Ticket Core):** Implemented `project_ticket_counters`, `tickets`, `ticket_assignments`, `ticket_status_history` (append-only), `ticket_validations`, `ticket_reverifications` (`D-10`), and `ticket_comments` with `TicketStateMachine` (`D-STATE` explicit `picked`, `D-07` no `draft` + edit lock, `D-08b` `closed_invalid` reopen + cycle-time exclusion), `TicketPolicy` (strict active membership + scoped permissions, zero `D-05` bypass for ticket content), scoped route bindings, and Livewire UI (`/tickets`, `/projects/{project}/tickets/*`).
- **Held out of this pass per prompt instructions:** ticket file attachments (`D-16b`) and Tiptap rich-text editor (`D-17`); Phase 4 workflows, Phase 5 chat, releases, and analytics remain unstarted.

### Batch 1 — QA Management Platform Restructuring (2026-12-24)

- **Phase A (`e459ed4`):** Consolidated `QA Head` + `Project Manager` into a single project-scoped **`QA Manager`** role (`project_id = NULL`, zero global admin permissions). Added `ticket.approve`, `test_case.*`, and `test_execution.*` permissions. Preserved legacy role rows (`QA Head`, `Project Manager`, `Developer`) and existing `User#3` membership without destructive deletion; removed Developer assignment UI from active v1 ticket detail.
- **Phase B (`460c7c0`):** Implemented `project_test_case_counters`, `test_cases`, `test_case_history` (append-only), `TestCasePolicy` (strict `D-05` isolation, tester sees assigned cases only), sequential `PRJ-TC-1` numbering, and Create/Edit/Assign/Detail UI.
- **Phase C (`84fb13c`):** Implemented append-only `test_executions` (`Pass` / `Fail` / `Blocked`, mandatory observations on `Fail`/`Blocked`, QA Manager review `accepted` / `retest_requested` with mandatory comment, **strict self-approval block**).
- **Phase D:** Integrated Test Cases & Testing Progress card and `CompleteTicketTesting` guardrail on Ticket Detail (ticket cannot close until `>= 1` test case exists and every case is `accepted`), plus QA Manager Project Testing Overview (`/projects/{project}/testing`) and QA Tester My Test Cases (`/my-test-cases`).
- **Batch 2 (Phases E–G: Approval Workflow, Project Chat, Final Integration)** implemented in Stages 2–4 below.
- `D-18 (SLA)`, `D-19`, `D-20`, `D-21`, and `D-22` remain open; `D-HOST`, `D-PUSH`, `D-CHAT-V2`, and `D-MFA` remain deferred.

### Master Mission — Stages 2–4 Implementation Note (2026-12-24)

- **Stage 2 (`e7ad5bb`) — Independent QA Tester Assignments & Many-to-One Support:** Granted `ticket.assign` to `QA Manager` (additive migration `2026_12_24_500001_grant_qa_manager_ticket_assign`). Enabled independent assign/reassign/unassign of active project QA Testers on both tickets (`CreateTicket`, `ReassignTicket`, `TicketForm`, `TicketDetail`) and test cases (`AssignTestCase`, `TestCaseForm` create & edit, `TestCaseDetail`), with QA Tester workload summary on Project Testing Overview. Confirmed **many-to-one** test case assignment (no unique constraint on `test_cases.assigned_tester_id`); reassigning one test case never alters sibling test cases or the ticket-level assignee. Preserved `ticket_assignments.to_user_id` NOT NULL history by closing `ended_at` on unassignment.
- **Stage 3A/3B (`43448c6`) — Ticket Review & Final Approval Workflow:** Added separate `tickets.review_status` (`pending_review`, `approved`, `rejected`, `needs_clarification` via `TicketReviewStatus`, distinct from `closed_invalid` / `D-08b`) and immutable append-only `ticket_approvals` table (`decision_type`: `ticket_review` | `final_completion`; `decision`: `approved` | `rejected` | `sent_back`; migration `2026_12_24_500002_create_ticket_approvals_table`). Implemented `ReviewTicket` (row lock, mandatory comment on `rejected`/`sent_back`, **strict self-approval block** for creator), `SubmitTicketForReview`, Approval Inbox (`/approvals`), and extended `CompleteTicketTesting` (requires `review_status === approved` + `>= 1` accepted test case, writes `final_completion`/`approved`).
- **Stage 3C (`d609596`) — Secure Project Group Chat (v1):** Implemented `chat_groups`, append-only `chat_group_members` (no unique `(group_id, user_id)`; stores both `history_access_from` and **`history_after_message_id`** to prevent MySQL 8 `TIMESTAMP` same-second history leakage on rejoin), plain-text `chat_messages` (optional same-project `ticket_id`, non-deletable), and membership-period-scoped `chat_group_reads` cursor (migration `2026_12_24_500003_create_project_chat_tables`). Enforced active user + active `project_members` + active `chat_group_members` + `group.view`/`group.message` in `ProjectChatService` across load, poll (`wire:poll.5s.visible`), send, unread, and cursor updates; hooked into `CreateProject`, `AddProjectMember`, and `RemoveProjectMember`.
- **Stage 4 — Role-Aware Dashboards & Navigation Integration:** Replaced `/home` overview with real-data `QA Manager Overview`, `QA Tester Workspace`, admin cards, and recent audit activity; added permission-gated `Approvals` and live-unread `Project Chat` sidebar links plus project/ticket chat links; added `tests/Feature/Integration/QaPlatformIntegrationTest.php`.
- **Stabilization Phase (2026-12-24):** Enforced `ticket.review_status === approved` server-side on `CreateTestCase` (with `lockForUpdate()` inside transaction), `TestCasePolicy::create($user, $project, $ticket)`, and `TestCaseForm`, with clear UI explanations on both `TicketDetail` and `TestCaseForm` when unavailable. Fixed `TicketDetail` eligible QA tester dropdown to filter by `test_execution.create` instead of `ticket.reverify`. Added `->active()` filtering to `ApprovalInbox` and sidebar `Approvals`/unread-chat counts. Updated `ticket-index` column label (`Assigned Tester`) and stale project overview subtitle. Verified with **68/68 PHPUnit tests (528 assertions)**, **MySQL 8.0.40 rolled-back E2E**, and **89/89 headless Brave Browser (Chromium 159) CDP checks** (`0` console errors, `0` 5xx).
- **Batch 5 (`23644fa`, 2026-12-24) — Evidence Management & Rich-Text Content:** Implemented centralized private `attachments` table (`2026_12_24_600001_create_attachments_table`, `InnoDB`, `utf8mb4_unicode_ci`), `AttachmentService` (server-side `finfo` MIME verification, UUID filenames on `local` disk outside public webroot, explicit blocklist, download-only ZIP, append-only archival), `AttachmentPolicy` (zero `D-05` bypass), `AttachmentController` (`nosniff`, `CSP: default-src 'none'; sandbox`, `private, no-store`), and reusable `AttachmentManager` Livewire component for Projects (20×25 MB), Tickets (5×20 MB), Test Executions (5×20 MB, independent per run), and Releases (10×25 MB). Installed `symfony/html-sanitizer v8.2.2` and Tiptap (`@tiptap/core`, `starter-kit`, `underline`, `link`) implementing `RichTextSanitizer` (`D-17`) across ticket descriptions, ticket comments, test execution observations, and release notes with full plain-text legacy rendering compatibility.
- **Batch 6 (2026-12-24) — Release Management & QA Analytics:** Added `release.create`/`release.edit`/`release.publish` grants for `QA Manager` (`2026_12_24_700001_grant_release_permissions_to_qa_manager`) and `releases`, `release_status_history`, `release_tickets` (`2026_12_24_700002_create_releases_tables`). Implemented `ReleaseStatus` lifecycle, `ManageRelease`, `ReleaseReadinessService`, `ReleasePolicy` (zero `D-05` bypass), Release UI reusing Batch 5 attachments, pure SQL-aggregated `QaAnalyticsService` (QA Manager & restricted QA Tester views, UTC storage / IST display), and audited formula-safe streaming CSV exports (`AnalyticsExportController`, `D-21` aligned). Fixed Livewire `&amp;` double-escaping on `TicketDetail` and `ReleaseDetail` attachment headings found during Brave CDP browser testing.
- **Final Product Development Mission (2026-12-24):** Implemented lightweight database-backed in-app notifications (`2026_12_24_800001_create_notifications_table` with unique `(notifiable_type, notifiable_id, dedupe_key)` constraint), `QaNotificationService` (`DB::afterCommit`, active-member & permission checks, zero self-notifications, immediate `D-26` revocation on member removal/project archive, zero chat message body leakage into notification payloads), `NotificationBell` (header badge + instant `notifications-updated` sync), and `/notifications` inbox. Upgraded `TicketIndex` (`#[Url]` deep-link filters, `reviewStatusFilter`, allowlisted sort, reset), `MyTestCases` (search + reset), `ApprovalInbox` (search + reset), and role-aware dashboard card deep links. Added `NotificationSystemTest` and `FullWorkflowE2ETest` covering Workflows A–F end-to-end.
- **Unchanged open/deferred items:** `D-18 (SLA)`, `D-19`, `D-20`, `D-21` (general policy), and `D-22` remain open; `D-HOST`, `D-PUSH`, `D-CHAT-V2`, and `D-MFA` remain deferred. `D-04` and `D-05` (exact 8 global Super Admin bypass permissions) remain unchanged.
