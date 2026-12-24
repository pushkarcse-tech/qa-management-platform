# Product Requirements Document (PRD)
## QA Bug Ticketing & Collaboration System

**Baseline:** APP PROJECT.pdf, version 1.0 draft, 11 pages  
**Status:** Expanded engineering baseline; product decisions remain open where marked.

## 1. Product vision

An internal web application for QA testers, QA leadership, developers, project managers and administrators to manage the complete lifecycle of software defects. The system centralizes ticket reporting, developer triage, configurable approvals, project discussions, release/test documentation, notifications, audit history and performance analytics.

## 2. Goals [SOURCE]

1. Track the complete bug lifecycle from reporting to closure.
2. Provide dynamic roles and permissions, including individual actionable UI elements.
3. Let administrators configure approval hierarchies without code changes.
4. Enable real-time QA/developer discussion with ticket context.
5. Measure turnaround time by developer and release.

## 3. Non-goals for v1 [SOURCE]

- Public/client-facing bug submission.
- Native mobile application; responsive web only.
- Git/source-control integration.
- Time tracking and billing.
- Video calls.

## 4. Personas and default roles [SOURCE]

Roles are seeded defaults, not hardcoded system identities. Super Admin can create and edit roles.

| Role | Primary responsibilities |
|---|---|
| Super Admin | Global configuration, users, roles, permissions, workflows and all system administration |
| QA Head | QA leadership, invalid-ticket decisions, approvals, dashboards and group management |
| QA Tester | Raise tickets and reverify fixes |
| Developer | Pick/assign tickets, validate, resolve and publish release notes |
| Project Manager (optional) | Read-only dashboards and reports |

A user may hold multiple roles. **Confirmed (D-04):** Effective permissions are the union of permissions granted by all roles assigned to the user, with no explicit deny mechanism in v1; all permissions are checked server-side. Project-scoped roles may differ between projects. **Confirmed (D-05):** Project membership is required to access project-scoped data; Super Admin may bypass project membership only for explicitly enumerated global permissions, and every privileged bypass must be audited (no unrestricted or implicit bypass).

## 5. Functional scope

### 5.1 Authentication and user management [SOURCE]
- Email/password login.
- Forgot/reset password.
- Admins invite users by email; public self-registration is disabled.
- Email and password authentication. Mandatory 2FA/MFA is not required.
- Admins can deactivate users and assign roles.
- Multiple roles per user; union of permissions (no explicit deny in v1; confirmed D-04).
- Session timeout and login audit log.

[RECOMMENDATION] Add session revocation on deactivation, recovery-token expiry and login throttling. **Confirmed (2026-12-24, `D-PHASE1-AUTH`):** Use Laravel Fortify (public registration disabled, no mandatory 2FA/MFA), admin-managed email invitations with 72-hour single-use hashed tokens, mark email verified on invitation acceptance, minimum 12-character passwords, 120-minute idle session timeout, and interactive `app:create-super-admin` command for initial setup.

### 5.2 Dynamic RBAC and button-level permissions [SOURCE]
- Create, edit, clone and delete roles in UI.
- Granular permission keys for every actionable operation.
- Permission matrix: permission rows grouped by module; role columns; checkboxes.
- UI must not render controls the user cannot use.
- Every server endpoint/action independently enforces permission; unauthorized requests return 403.
- Permissions can be project-scoped; project membership is required for project-scoped data, and Super Admin may bypass only for these explicitly enumerated global permissions: `user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage` (every bypass audited; `project.member.manage` does NOT grant access to tickets, attachments, releases, or chat history; confirmed D-05).
- Audit role/permission changes.

Initial permission keys from source:
`ticket.create`, `ticket.pick`, `ticket.assign`, `ticket.mark_valid`, `ticket.mark_invalid`, `ticket.resolve`, `ticket.reverify`, `ticket.reopen`, `ticket.close`, `group.create`, `group.add_member`, `release.create`, `dashboard.view`, `dashboard.export`, `role.manage`, `workflow.manage`.

Additional keys to define in the permission catalogue include user management, project management, ticket view/update/comment/attachment, group view/message/member removal, release view/edit/publish, approval act/delegate, audit view, settings management and notification preferences.

### 5.3 Projects/products [SOURCE]
- Create projects with name, code/key, description, status and start date.
- Project members include QA and developers with project-level role.
- Developers can view all tickets in their assigned projects. Ticket actions such as edit, assign, resolve and validate remain controlled by separate permissions.
- Project-wise ticket number, e.g. `PRJ-101`.
- Project-configurable severity (default: Critical, High, Medium, Low), priority (default: P1 Urgent, P2 High, P3 Normal, P4 Low), modules/components and environments. Store timestamps in UTC; default display timezone `Asia/Kolkata` (confirmed D-18; numerical SLA durations deferred).

[RECOMMENDATION] Project code must be unique and immutable once tickets exist, or changes must preserve historical ticket identifiers. Use a transaction-safe counter per project; never calculate the next number with `MAX(ticket_no)+1`.

### 5.4 Ticket management [SOURCE]
Who can raise: QA team members with `ticket.create`.

Required fields:
- Project and module.
- Title, max 200 characters.
- Rich-text description containing steps to reproduce, expected result and actual result.
- Up to 5 attachments; max 20 MB per file (configurable); private storage, random filenames, server-side MIME verification, strict allowlist/blocklist; ZIP download-only (confirmed D-16b; malware scanning deferred to production planning).
- Configurable severity and priority.
- Optional environment/build version.
- Raised-by and raised-at set automatically.
- One primary developer owner at a time (confirmed; optional watchers/collaborators remain separate).
- Status controlled by workflow (**no `draft` status in v1**, confirmed D-07; **`picked` is an explicit ticket status**, confirmed D-STATE).

Default lifecycle:
1. QA raises ticket. If configured, it enters Pending Approval before becoming visible/available to developers. (Authorized edits allowed while `open` or `pending_approval`; core reproduction fields locked once development starts — confirmed D-07.)
2. Eligible developer picks/self-assigns the ticket (`picked`). One primary owner at a time.
3. Developer may reassign; reason optional or mandatory by configuration; full assignment history stored.
4. Developer marks Valid or Invalid.
   - Invalid requires a mandatory reason/comment. Notify ticket raiser and QA Head in-app and email.
   - QA Head accepts invalid (moving ticket to separate terminal status `closed_invalid`) or sends it back to developer.
   - Valid moves to In Progress.
5. Developer resolves with resolution note, optional attachments and fix build version.
6. Original QA tester reverifies (QA Head may reassign reverification to another active QA member in the same project with a mandatory reason and audit history — confirmed D-10).
   - Pass: Closed.
   - Fail: Reopened, same developer notified, QA comment/evidence recorded, reopen count incremented.
7. Resolved and closed tickets (`closed` / `closed_invalid`) are read-only except through explicitly authorized workflows; reopening `closed` or `closed_invalid` requires `ticket.reopen_closed` and a mandatory reason (invalid tickets tracked separately from normal cycle-time metrics — confirmed D-08b).

Other ticket capabilities:
- Workflow engine blocks invalid transitions.
- Each transition stores timestamp, actor and comment in immutable history.
- Detail page includes comments, @mentions and activity timeline.
- Filters: project, status, severity, assignee, raiser, date range and search.
- Saved filters.
- Kanban and list views.
- Duplicate-ticket suggestion is nice-to-have.

### 5.5 Configurable approval hierarchy [SOURCE]
- Configure globally or per project.
- Ordered steps, step name, approver selector (role, specific user or raiser's reporting manager), and mode (sequential, any-one-of, all-of). Confirmed (D-12): `any-one-of` completes on first approval; `all-of` requires every assigned approver; reject/send-back stops the step with a mandatory comment; guarded by DB transactions and row locking.
- Trigger approval after ticket creation, invalid mark, resolve/before close, or other configured ticket events.
- Conditional rules based on severity, project or module.
- Approver actions: Approve, Reject (mandatory comment), Send back.
- Rejection returns ticket to previous or configured fallback state.
- SLA reminder/escalation after N hours; **never auto-approve on timeout**, and missing/inactive approvers trigger an explicit fallback and audit record (confirmed D-13).
- Delegation for approvers on leave.
- Version configurations; pin immutable workflow versions to approval instances so edits affect future instances only (confirmed D-11).

### 5.6 Discussion groups/chat [SOURCE]
- Project-linked groups created by QA Head or users with `group.create`.
- Select QA team members; developers may also be members.
- **V1 is intentionally simple:** project-linked group discussion with plain text messages, sender name, timestamp and basic unread indication.
- A message may include a simple `#PRJ-101` ticket reference that links to the ticket only when the viewer has permission to view it.
- Ticket page includes “Discuss in group”.
- Group admins can add/remove members.
- **When a member is removed, they immediately lose access to the entire group's message history and all future messages.** Enforce this server-side.
- **If a removed member is later re-added to the group, they must only see messages sent after they rejoin.**
- Keep retained messages according to the organization's retention/audit policy; removing a member does not delete messages.
- Removing a user from a **project** immediately revokes access to that project's tickets, attachments, releases, and discussion groups.
- Defer attachments, rich replies/threads, @mentions, emoji reactions, per-message read receipts, typing indicators, message editing/soft-deletion, and advanced message search unless approved as a later enhancement.
- Use straightforward **polling** in v1; do not add Laravel Reverb/WebSockets or complex chat infrastructure for v1.

### 5.7 Notifications [SOURCE]
Channels: in-app, email, optional browser push. User preferences supported. Emails dispatched via queues (database or Redis).

| Event | Recipients |
|---|---|
| Ticket raised | Project developers / approvers |
| Picked/assigned/reassigned | Assignee and raiser |
| Marked invalid | Raiser and QA Head |
| Marked valid | Raiser |
| Resolved | Raiser; reverification pending |
| Reverification failed/reopened | Same developer |
| Approval pending/escalated | Approver |
| Release note published | Project QA team |
| New group message | Relevant group members (mentions deferred from v1) |

### 5.8 Developer release notes [SOURCE]
- Developer creates New Implementation/Release entry for project.
- Fields: title, version/build, project, modules, release date, rich-text change log, rich-text test guide (what to test, steps, test data, expected results, known limitations), optional attachments (max 10 files, 25 MB each, confirmed D-16b) and linked tickets.
- Draft then Published.
- Publishing notifies QA team.
- Edit history retained, including edits after publication.
- QA can raise a ticket directly from release note; ticket links to release for release-wise measurement.

### 5.9 Dashboards and analytics [SOURCE]
Filters: project, developer, QA tester, date range, severity and module. Access requires `dashboard.view`.

Ticket turnaround metrics:
- Time to Pick = Raised → Picked.
- Time to Validate = Picked → Valid/Invalid.
- Time to Resolve = Valid → Resolved.
- Time to Reverify = Resolved → Closed/Reopened.
- Total Cycle Time = Raised → Closed.
- Reopen Rate = Reopened / Resolved.
- Invalid Rate = Invalid / Total, per developer and tester.

Developer table: tickets assigned/resolved, average/median/p90 times, reopen count and SLA breach count.
Charts: time trends, status funnel, aging buckets (0–2d, 3–7d, 8+d), severity distribution.

Release dashboard:
- Tickets raised against each release.
- Time to first bug = release publish → first ticket.
- Tickets per release; tickets within 24h, 48h and 7 days.
- Developer-wise bug density and release quality trend.

QA view: tickets raised per tester, invalid ratio, reverification pending.
Operational view: pending approvals, overdue tickets, tickets unpicked over configurable X hours.
Export CSV, Excel and PDF with `dashboard.export`.
Heavy aggregations use summary tables or cached queries (nightly plus near-real-time).

### 5.10 Audit and activity logs [SOURCE]
Record important actions: login, role changes, workflow changes, ticket transitions, uploads and deletions. Capture actor, action, entity, old/new values, time and IP address.

## 6. Key screens [SOURCE]
- Login.
- Projects list/detail.
- Ticket list in Kanban and list modes.
- Ticket create.
- Ticket detail with timeline, comments, attachments and permission-based actions.
- Approvals inbox.
- Chat groups.
- Release notes list/create/view.
- Turnaround, developer-wise and release-wise dashboards.
- Admin users, roles/permission matrix, workflow builder, project settings, audit log.
- Notifications center.

## 7. Non-functional targets [SOURCE]
- Security: OWASP Top 10, CSRF/XSS protection, rate limiting, strict file validation, server-side permissions, encrypted secrets, HTTPS.
- Performance: paginated list pages under 2 seconds; chat message latency under 1 second; dashboards under 3 seconds with 100k tickets.
- Scale: 500 concurrent users, 100k+ tickets, 1M+ messages.
- Availability: 99.5% uptime; daily database and file backups.
- Responsive English UI; Hindi labels optional later.
- Immutable ticket transition history.
- PHPUnit/Pest feature tests and UAT.

These are target service levels, not verified current performance. Load testing and infrastructure sizing are required before claiming compliance.

## 8. Success metrics [SOURCE]
- Reduce average ticket cycle time by 30% against a 3-month baseline.
- 100% of tickets have traceable status history and owner.
- Reopen and invalid rates visible and trending down.
- Zero unauthorized-action incidents verified by permission audits.
