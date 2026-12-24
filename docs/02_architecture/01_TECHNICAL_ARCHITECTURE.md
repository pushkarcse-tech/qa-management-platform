# Technical Architecture

## 1. Recommended stack

| Layer | Recommendation | Reason |
|---|---|---|
| Runtime | PHP 8.3+ | Required by Laravel 13 |
| Framework | Laravel 13 | Supported framework for a new December 2026 build |
| Database | MySQL 8, InnoDB, utf8mb4 | Relational integrity and transactions |
| UI | Blade + Livewire + Alpine.js + Tailwind CSS | Confirmed (`D-PHASE1-AUTH`); cohesive Laravel full-stack approach |
| Authentication | Laravel Fortify (registration & mandatory 2FA disabled) | Confirmed (`D-PHASE1-AUTH`); verify Laravel 13 compatibility before install |
| RBAC | `spatie/laravel-permission` | Confirmed (`D-PHASE1-AUTH`); verify Laravel 13 compatibility (`^7.0` / `^8.0`) & global/project scope design before install |
| Rich Text | Tiptap (or equivalent maintained editor) + `symfony/html-sanitizer` | Confirmed (`D-17`); strict server-side allowlist sanitization |
| Realtime / Chat | Simple authenticated polling (Livewire) in v1 | Reverb + Echo deferred post-v1 |
| Queue/cache | Redis + Horizon in production where supported | Notifications, email, escalations and aggregation |
| Local queue | Database queue acceptable for development | Low-friction setup |
| Files | Laravel filesystem, private local storage initially; S3-compatible private object storage for production scale | Controlled downloads and scalable storage |
| Tests | Pest or PHPUnit | Feature, unit and integration testing |
| Charts | Chart.js or ApexCharts | Dashboard visualizations |
| API | Laravel Sanctum only when API/mobile client is needed | Avoid premature API surface |

Version note: source PRD says Laravel 11 / PHP 8.2+. Laravel 11 security support ended 12 March 2026. Laravel 13 requires PHP 8.3+ and official security support is listed through 17 March 2028. **Owner confirmed:** Laravel 13 + PHP 8.3+ + MySQL 8; hosting deferred until deployment planning. Sources: https://laravel.com/docs/releases and https://laravel.com/docs/13.x/deployment

## 2. Architecture style

Use a **modular monolith**. One Laravel application and one relational database for a single organization with multiple projects. Do not add multi-tenancy or split into microservices for v1.

Modules:
- Identity & Access
- Organization/Users (single-organization assumption pending approval)
- Projects
- Tickets
- Workflow & Approvals
- Collaboration/Chat
- Attachments
- Releases
- Notifications
- Analytics/Reporting
- Audit

## 3. Request flow

```mermaid
flowchart TD
  Browser[Browser: Blade + Livewire] --> Web[Laravel web routes]
  Web --> Auth[Authentication middleware]
  Auth --> Scope[Project membership + permission checks]
  Scope --> Request[Form Request validation]
  Request --> Action[Application Action / Domain Service]
  Action --> DB[(MySQL)]
  Action --> Event[Domain event]
  Event --> Queue[Queue jobs]
  Queue --> Mail[Email / in-app notifications]
  DB --> Reports[Analytics queries / summaries]
```

Every command that changes business state must pass authentication, project scope, authorization, validation and domain invariants.

Authorization rules (confirmed D-04 & D-05):
- **Permission union (D-04):** Effective permissions are the union of permissions granted by all roles assigned to the user; no explicit deny mechanism exists in v1. All checks run server-side.
- **Global permission override (D-05):** Project membership is required to access project-scoped data. `Super Admin` may bypass project membership **only** for these explicitly enumerated global permissions: `user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage` (no unrestricted or implicit `Gate::before` bypass). `project.member.manage` must **not** grant access to project tickets, attachments, releases, or private chat history. Every privileged bypass must write an entry to `audit_logs`.

## 4. Module boundaries

| Module | Owns | Must not own |
|---|---|---|
| Identity & Access | Users, sessions, roles, permissions, project assignments | Ticket state rules |
| Projects | Project lifecycle, members, configurable values | Global auth |
| Tickets | Ticket creation, fields, comments, attachments, assignment, state transitions | Approval-chain configuration |
| Workflow | Workflow definitions, versions, rules, approval instances/actions | Ticket presentation |
| Chat | Groups, membership, plain-text messages, basic unread cursor, optional ticket link | Ticket status changes; v1 excludes attachments/replies/mentions/reactions |
| Releases | Release records, test guide, linked tickets, publish history | Ticket workflow |
| Notifications | Delivery preferences, notification records, email/broadcast jobs | Authorization decisions |
| Analytics | Metric definitions, aggregations, exports | Mutating tickets |
| Audit | Append-only records of sensitive actions | User-facing business state |

## 5. Domain services / actions

Create explicit, testable actions such as:
- `CreateTicket`
- `PickTicket`
- `ReassignTicket`
- `MarkTicketValid`
- `MarkTicketInvalid`
- `ResolveTicket`
- `SubmitReverification`
- `ReopenTicket`
- `CloseTicket`
- `CreateApprovalInstance`
- `ActOnApproval`
- `PublishRelease`
- `AddGroupMember`
- `RemoveGroupMember`
- `SendGroupMessage`
- `ExportDashboard`

Do not put business rules only in Livewire components or controllers. Controllers/components should authorize, validate and delegate.

## 6. Ticket state machine

Confirmed internal states (`D-07` removes `draft` in v1; `D-STATE` makes `picked` explicit; `D-08` adds `closed_invalid`):
- `pending_approval`
- `open`
- `picked`
- `invalid_pending_qa_decision`
- `closed_invalid`
- `in_progress`
- `resolved`
- `reverification`
- `reopened`
- `closed`

`picked` is an explicit ticket status (`D-STATE`). Validation transitions a `picked` ticket to `in_progress` or `invalid_pending_qa_decision`.

Example transition outline:

```mermaid
stateDiagram-v2
  [*] --> pending_approval: workflow required
  [*] --> open: no pre-open approval
  pending_approval --> open: approved
  open --> picked
  picked --> in_progress: valid
  picked --> invalid_pending_qa_decision: invalid
  invalid_pending_qa_decision --> closed_invalid: QA accepts invalid
  invalid_pending_qa_decision --> picked: QA sends back
  in_progress --> resolved
  resolved --> reverification
  reverification --> closed: pass
  reverification --> reopened: fail
  reopened --> in_progress: same owner resumes
  closed --> reopened: ticket.reopen_closed + reason
  closed_invalid --> reopened: ticket.reopen_closed + reason
```

All transitions must:
1. Verify current state and allowed transition.
2. Verify actor permission and project membership.
3. Verify required comment/reason/evidence.
4. Execute in a DB transaction with row lock.
5. Write immutable transition history.
6. Update current ticket state.
7. Emit domain event after commit.
8. Dispatch notifications asynchronously and idempotently.

## 7. Concurrency and consistency

- Ticket pick: transaction + `SELECT ... FOR UPDATE` equivalent through Eloquent lockForUpdate; re-check eligibility inside lock.
- Ticket number: `project_ticket_counters` row locked and incremented transactionally.
- Workflow approvals: unique constraints prevent duplicate active approval action per actor/step; transactions guard completion.
- Notifications: use unique event identifiers/idempotency keys where duplicate delivery would be harmful.
- Chat unread indicator: one cursor row per `(group_id, user_id)` (`last_read_message_id`) for v1. Per-message read receipts are deferred.
- Release publishing: transaction changes status and records published version before dispatching event.

## 8. Real-time events & group discussions (v1)

**Owner confirmed:** V1 communication is simple plain-text group messaging with **polling** (no attachments, replies, mentions, reactions, or Reverb/WebSockets in v1).

A removed group member must immediately lose access to the group's entire message history and future messages. If later re-added, they must only see messages sent **after** they rejoin (`history_access_from`). Removing a user from a **project** must immediately revoke access to its tickets, attachments, releases, and discussion groups. Re-check membership on every history/message request; hiding a group in the UI is not sufficient.

## 9. File handling

- Store outside public web root or in private object storage.
- Random generated storage names; retain original filename only as metadata.
- Validate extension, MIME detected from bytes, file size and context-specific allowlist.
- Reject executable/script formats and archive bombs; consider antivirus scanning.
- Never trust browser-provided MIME.
- Download through an authorization-checked controller or short-lived signed URL.
- Log upload/download/delete events.
- Apply per-user/project quotas and retention policy.

## 10. Analytics design

Begin with query-based metrics over immutable event history. Add summary tables/materialized aggregates only after profiling demonstrates need. Keep metric formulas in one documented analytics service, not duplicated across chart components.

Use UTC timestamps and explicit timezone conversion for display and date filters. Define cohort/window semantics before reporting.

## 11. Deployment topology (target)

```mermaid
flowchart LR
  User[Users] --> HTTPS[HTTPS reverse proxy]
  HTTPS --> App[Laravel web app]
  App --> DB[(MySQL primary)]
  App --> Redis[(Redis cache/queue)]
  App --> PrivateFiles[Private object storage]
  Redis --> Workers[Queue workers / Horizon]
  Workers --> Mail[Email provider]
  Scheduler[Laravel scheduler] --> App
  DB --> Backup[Encrypted backups]
  PrivateFiles --> Backup
```

The topology must be sized and load-tested against 500 concurrent users, 100k+ tickets and 1M+ messages. Those are PRD targets, not guaranteed by framework choice.
