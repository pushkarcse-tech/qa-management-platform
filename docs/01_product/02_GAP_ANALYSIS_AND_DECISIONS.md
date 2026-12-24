# Gap Analysis, Ambiguities & Product Decisions

This document prevents an AI coding agent from inventing important business rules.

## A. Critical decisions required before implementation

| ID | Topic | Current ambiguity | Recommended default | Owner decision |
|---|---|---|---|---|
| D-01 | Framework version | PRD says Laravel 11 | Laravel 13 + PHP 8.3+ for a new build | **CONFIRMED:** Laravel 13, PHP 8.3+ and MySQL 8 |
| D-02 | User tenancy | Internal app, but company/team boundaries not described | **CONFIRMED:** One organization with multiple projects; no multi-tenant architecture or organization-switching in v1 | Approved by owner |
| D-03 | User provisioning | Admin creates users; self-registration not specified | Disable public registration; admins invite users by email | **CONFIRMED:** Admin email invitations; no public self-registration |
| D-04 | Role union vs deny | Permissions are union of roles; explicit deny not described | Allow if any applicable role grants; no explicit deny in v1 | Pending |
| D-05 | Global vs project permission | Project scope described, precedence unclear | Project assignment required for project data; global admin bypass explicitly enumerated and audited | Pending |
| D-06 | Ticket visibility | Who can view tickets across project? | Developers can view all tickets in their assigned projects; actions remain permission-controlled | **CONFIRMED:** Developers can view all tickets in assigned projects |
| D-07 | Ticket edit rules | Closed ticket immutable; other status edit matrix absent | Define editable fields per state and actor | Pending |
| D-08 | Invalid decision | QA Head accepts invalid or sends back; exact terminal state unclear | Separate terminal outcome `closed_invalid` from normal `closed`; decide if reopen is allowed | **CONFIRMED:** Separate `closed_invalid` status (reopen/metrics rule still open) |
| D-09 | Multi-assignee | Field says assignee(s), lifecycle says one primary owner | One primary owner plus optional watchers/collaborators, not multiple owners | **CONFIRMED:** One primary developer owner per ticket |
| D-10 | Reverification actor | Original QA tester reverifies; absence/leave handling unspecified | QA Head may reassign reverification with recorded reason | Pending |
| D-11 | Workflow versioning | In-flight ticket retains old chain; migration of in-flight chain unspecified | Pin immutable workflow version on ticket; manual migration action only | Pending |
| D-12 | Approval any-one/all-of | Cancellation/remaining approvals after decision unspecified | Any-one completes on first approval; all-of requires every approver; reject/send-back rules configured | Pending |
| D-13 | Escalation | "Next level" could be ambiguous | Escalate to configured escalation target; never auto-approve | Pending |
| D-14 | Chat membership history | Configurable history after removal | **CONFIRMED:** Once removed from a group, a user cannot access that group's chat history or future messages. If later re-added, they only see messages sent after rejoining. Retention for authorized administrators is a separate policy. | Approved by owner |
| D-15 | Message deletion | Soft delete and placeholder; admin moderation unspecified | Defer message editing/deletion in simple v1 chat | **CONFIRMED:** Deferred from v1 |
| D-16 | Attachments | Different file types and limits for tickets/chat/releases | Separate policies per upload context; private storage by default; no chat attachments in v1 | **CONFIRMED (chat):** No chat attachments in v1 (ticket/release allowlists pending) |
| D-17 | Rich text | Editor and allowed markup not defined | Sanitized allowlisted HTML; store sanitized content; no arbitrary scripts/iframes | Pending |
| D-18 | SLA | SLA thresholds and business calendar absent | Configurable calendar/timezone and per-severity SLA policies | Pending |
| D-19 | Analytics definitions | Denominator/window rules for rates unclear | Define cohort, date window, cancelled/invalid exclusions and reopened counting | Pending |
| D-20 | Baseline | 3-month baseline required for 30% reduction | Import or manually establish historical baseline before measuring | Pending |
| D-21 | Exports | Sensitive data scope not defined | Export same authorized rows/fields as dashboard; audit every export | Pending |
| D-22 | Data retention | Audit/chat/file retention unspecified | Retention schedule per data class; legal owner approval | Pending |
| D-23 | Browser push | Optional, browser/device support unspecified | Defer to later phase; in-app/email first | **CONFIRMED:** In-app and email initially; browser push deferred |
| D-24 | Search | Message search and ticket search specified, implementation unspecified | MySQL full-text/indexed search for tickets; advanced message search deferred from v1 | **CONFIRMED (chat):** Advanced message search deferred from v1 |
| D-25 | Project deletion | Not specified | Archive projects; do not cascade-delete tickets/audit history | **CONFIRMED:** Archive projects instead of permanently deleting |

## B. Important technical gaps to close

1. **Concurrency:** two developers may click Pick simultaneously. Use a database transaction and row-level lock; exactly one succeeds.
2. **Ticket numbering:** use a per-project counter table and transaction, not `MAX()+1`.
3. **Workflow safety:** all transitions must go through one domain service/state machine, not scattered controller conditionals.
4. **Approval idempotency:** duplicate queue jobs/events must not create duplicate approvals or notifications.
5. **Realtime authorization:** private channel access must verify current project/group membership on every subscription.
6. **File download authorization:** random filenames do not provide access control. Every download must authorize the user and use private storage.
7. **Rich text sanitization:** do not trust editor output; sanitize on server using a maintained allowlist sanitizer.
8. **Audit immutability:** application roles should not update/delete audit rows. Consider append-only DB permissions and external log export for higher assurance.
9. **Analytics semantics:** store event timestamps and define exactly which transitions contribute to each metric.
10. **User deactivation:** revoke sessions/tokens, remove access to private channels, and retain historical attribution.
11. **Project membership changes:** decide whether removed members retain access to historic tickets/files/messages.
12. **Timezone:** store timestamps in UTC; render in configured user/project timezone.
13. **Backups:** define restore-point objective (RPO), recovery-time objective (RTO), retention and restore drills.
14. **Performance:** indexes must be derived from actual filters and query plans; test with realistic seeded volumes.

## C. Recommended product defaults (for approval)

- Single organization, multiple projects.
- No public sign-up; admin-controlled accounts.
- One primary assignee; watchers are separate.
- Closed and closed-invalid are distinct outcomes.
- All ticket state changes use explicit commands and server-side authorization.
- Project membership is required for project resources unless a documented global permission applies.
- Attachments are private and served through authorized download routes.
- Email and in-app notifications in v1; browser push deferred.
- Simple polling for v1 group discussions (Reverb/WebSockets deferred post-v1).
- Redis for production queues/cache if operations can support it; database queue acceptable for local development only.
- Start with a modular monolith, not microservices.

## D. Questions to resolve with the product owner

1. Can QA testers edit a ticket after submission? Which fields and until what status?
2. Does “Accepted Invalid” count as a closed ticket in cycle-time and reopen metrics?
3. Should a QA Head be able to reassign reverification if the original tester is unavailable?
4. What are the exact severity levels, priority levels and default SLA durations?
5. Who can export reports, and should exported data be watermarked or logged?
6. What hosting environment and budget are available?

## E. Owner-confirmed decisions and simplifications

- **User onboarding:** Disable public self-registration. Admins invite users by email; the invitation flow should allow the invited user to set their own password securely.
- **Developer ticket visibility:** Developers can view every ticket in projects they are assigned to. Viewing a ticket does not automatically grant permission to edit, assign, resolve, validate, or perform other actions; enforce each action through its permission key and server-side authorization.
- **Authentication:** Use email and password. Mandatory 2FA/MFA is not required. Do not block login on an MFA setup step. Keep the authentication implementation compatible with adding optional MFA later if the owner requests it.

- **Single organization:** Build one internal workspace with multiple projects. Do not add tenant tables, tenant switching, tenant-specific billing or cross-organization isolation.
- **Simple communication:** Treat chat as a lightweight project group discussion feature, not a full messaging platform. V1 should support plain text messages, timestamps, sender identity, basic unread indication and simple ticket references. Defer typing indicators, reactions, complex threaded replies, advanced message search, read receipts and elaborate chat controls unless the owner later requests them.
- **Removal means no history access:** Once a member is removed from a group, deny access to all messages in that group, including messages sent before removal. Enforce this on server-side message/history endpoints and private realtime channel authorization, not only by hiding the chat in the UI. Keep retained messages in storage for the organization's audit/retention policy; removal does not mean deletion.
- Keep communication UI and implementation straightforward. Do not introduce a separate microservice, Reverb/WebSockets, or a complex event architecture just for chat in v1; use polling.
- **Re-added group members:** If a user is removed and later re-added to a chat group, they must only see messages sent after they rejoin.
- **Project member removal:** Removing someone from a project must immediately revoke access to its tickets, attachments, releases, and discussion groups.
- **Hosting:** Hosting decisions are deferred until deployment planning.
