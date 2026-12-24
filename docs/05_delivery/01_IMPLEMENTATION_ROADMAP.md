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
- Laravel project, database, starter authentication.
- Admin-controlled user creation/invitation.
- Admin email invitations, email verification/reset, session policy (email + password; no mandatory MFA).
- User active/deactivated lifecycle.
- Login audit.
- Seeded roles and permissions.

Tests:
- Auth lifecycle.
- Session invalidation.
- Permission denial.
- Admin-only user management.

## Phase 2 — Projects and scoped access
Deliverables:
- Project CRUD/archive.
- Project membership and project-level roles.
- Configurable module/severity/priority/environment.
- Permission matrix UI.
- Scope-aware policies.

Tests:
- Cross-project access denial.
- Role union behavior.
- Project member removal.
- Permission change audit.

## Phase 3 — Ticket core
Deliverables:
- Transaction-safe project ticket numbers.
- Create/list/detail/edit.
- List filters, pagination and initial Kanban.
- Comments, attachments and activity timeline.
- Assignment history and primary owner.
- Centralized state machine and immutable status history.

Tests:
- Ticket CRUD and validation.
- Simultaneous pick.
- Invalid transitions.
- Attachment access control.
- IDOR and mass assignment.

## Phase 4 — Approval engine
Deliverables:
- Workflow builder and versioning.
- Sequential, any-one and all-of steps.
- Approver resolution by role/user/reporting manager.
- Approve/reject/send-back.
- SLA reminders/escalation and delegation.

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
