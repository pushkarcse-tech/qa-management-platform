# Implementation Roadmap & Definition of Done

Build incrementally. Do not ask an AI agent to generate the whole application in one prompt.

## Phase 0 — Decisions and setup
Deliverables:
- Product owner decisions D-01 through D-25 recorded.
- Laravel/PHP/hosting compatibility confirmed.
- Git repository created; protected main branch; feature branches.
- Local environment works; `.env.example` has no secrets.
- CI runs formatting, static analysis and tests.
- Project docs committed.

Exit criteria:
- `php artisan about`, migrations and test suite run successfully.
- No app features built on unresolved critical architecture assumptions.

## Phase 1 — Foundation and identity
Deliverables:
- Laravel project, database, **Laravel Fortify** authentication + **Livewire** UI shell (verify Laravel 13 compatibility before installing packages).
- Admin-controlled user creation/invitation (public registration disabled).
- Admin email invitations (**72-hour, single-use, hashed tokens**; email verified on acceptance), **12-char min password**, **120-min idle session timeout**, email + password with **no mandatory 2FA**.
- Interactive **`app:create-super-admin`** command for initial admin setup.
- User active/deactivated lifecycle and immediate session revocation.
- Login audit and `audit_logs` foundation.
- Seeded roles and permissions via **`spatie/laravel-permission`** (after verifying Laravel 13 compatibility).

Tests:
- Auth lifecycle.
- Session invalidation.
- Permission denial and multi-role union behavior (D-04; no explicit deny).
- Admin-only user management.

## Phase 2 — Projects and scoped access
Deliverables:
- Project CRUD/archive.
- Project membership and project-level roles (enforcing `D-05` 8-permission enumerated Super Admin bypass; `project.member.manage` does not grant access to tickets/attachments/releases/chat).
- Configurable module/severity (default: Critical, High, Medium, Low), priority (default: P1 Urgent, P2 High, P3 Normal, P4 Low), environment, and display timezone (default: `Asia/Kolkata`, UTC storage; confirmed D-18).
- Permission matrix UI.
- Scope-aware policies.

Tests:
- Cross-project access denial.
- Role union behavior (D-04).
- Super Admin bypass denied for non-enumerated project actions and audited when an explicitly enumerated global permission bypasses project membership (D-05).
- Project member removal.
- Permission change audit.

## Phase 3 — Ticket core
Deliverables:
- Transaction-safe project ticket numbers.
- Create/list/detail/edit.
- List filters, pagination and initial Kanban.
- Comments, attachments and activity timeline.
- Assignment history and primary owner.
- Centralized state machine (`picked` explicit per `D-STATE`; no `draft` status in v1 per `D-07`; edit locks once development starts; `closed_invalid` reopen requires `ticket.reopen_closed` + mandatory reason per `D-08b`) and immutable status history.
- QA reverification reassignment by QA Head with mandatory reason and audit history (`D-10`, dedicated `ticket_reverifications` table).
- Tiptap rich-text editor with mandatory server-side `symfony/html-sanitizer` allowlist (`D-17`) and private ticket attachments (5 files / 20 MB each, MIME check, ZIP download-only per `D-16b`).

Tests:
- Ticket CRUD and validation.
- Simultaneous pick.
- Invalid transitions.
- Attachment access control.
- IDOR and mass assignment.

## Phase 4 — Approval engine
Deliverables:
- Workflow builder and immutable version pinning (`D-11`; edits affect future instances only).
- Sequential, `any-one-of` and `all-of` steps with DB transactions and row locking; reject/send-back stops step with mandatory comment (`D-12`).
- Approver resolution by role/user/reporting manager.
- Approve/reject/send-back.
- SLA reminders/escalation (never auto-approve) and explicit missing/inactive approver fallback with audit record (`D-13`). Delegation supported.

Tests:
- Every mode and branch.
- Workflow version pinning.
- Duplicate job/action idempotency.
- Delegation authorization.
- Escalation never silently approves.

## Phase 5 — Simple v1 group discussions (polling)
Deliverables:
- Project-linked groups and member add/remove.
- Plain-text messages with sender name, timestamp, and polling refresh.
- Optional `#PRJ-101` ticket references (permission-checked).
- "Discuss in group" link from ticket page.
- Basic unread indicator (`last_read_message_id` cursor).
- Server-side enforcement: removed member loses all history; re-added member sees only messages after rejoin.
- *Deferred post-v1:* attachments, replies/threads, @mentions, emoji reactions, per-message read receipts, editing/deletion, advanced search, Reverb/WebSockets.

Tests:
- Non-member access denial.
- Removed member loses all past and future messages.
- Re-added member sees only messages sent after rejoining.
- Project member removal revokes access to group.
- Cross-project ticket reference denial.
- Message spam/rate limit and XSS escaping.

## Phase 6 — Releases and notifications
Deliverables:
- Release drafts and publishing.
- Change log/test guide and version history.
- Ticket-to-release linking.
- In-app and email notifications.
- User notification preferences.
- Queue retry/failure handling.

Tests:
- Only authorized publishers can publish.
- Draft not visible as published.
- Notification recipient correctness.
- Duplicate notification prevention.

## Phase 7 — Analytics and exports
Deliverables:
- Approved metric definitions.
- Turnaround, developer, release, QA and operational dashboards.
- CSV/Excel/PDF exports.
- Audit export events.
- Cached/summary aggregation if justified.

Tests:
- Metric formula unit tests.
- Date boundary/timezone tests.
- Project scope in all charts/exports.
- Large dataset query profiling.

## Phase 8 — Hardening and release
Deliverables:
- Responsive UI/accessibility pass.
- Full security test suite.
- Load tests against target volumes.
- Monitoring/logging/alerting.
- Encrypted DB/file backups and restore drill.
- Production deployment runbook.
- UAT sign-off and known-issues register.

## Definition of done for every feature

A feature is not done because the screen looks correct. It is done only when:
1. Requirements and acceptance criteria are written.
2. UI works in desktop/tablet/mobile.
3. Server-side validation exists.
4. Authorization is enforced server-side.
5. Database constraints and transactions protect invariants.
6. Loading, empty, success and error states exist.
7. Audit/notification behavior is implemented where required.
8. Automated tests cover happy path, failure path and unauthorized path.
9. Relevant tests and static checks pass.
10. AI agent reports changed files, commands run, test results and known limitations.

## Release gates

- Never merge code with failing tests.
- Never use production data in local development.
- Never commit `.env`, credentials, access tokens or private uploads.
- Never run destructive migrations against production without reviewed backup and rollback plan.
- Never mark a security control complete based only on code inspection; test it.
