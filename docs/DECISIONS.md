# Confirmed Architecture & Product Decisions

**Project:** QA Bug Ticketing & Collaboration System  
**Repository path:** `~/Downloads/qa-bug-collaboration`  
**Last updated:** 2026-12-24  
**Phase:** Phase 0 (Decisions, documentation reconciliation, and environment readiness)

This file is the single source of truth for owner-confirmed decisions, deferred items, and decisions still awaiting approval before later phases.

---

## 1. Confirmed Decisions

| ID | Topic | Confirmed Decision | Date |
|---|---|---|---|
| D-01 | Framework & runtime stack | Use **Laravel 13**, **PHP 8.3+**, and **MySQL 8** (`InnoDB`, `utf8mb4`). (Laravel 11 security support ended 12 March 2026; Laravel 13 security support runs through 17 March 2028.) | 2026-12-24 |
| D-02 | Organization / tenancy | **Single organization** with multiple projects. No multi-tenancy, tenant tables, or organization switching in v1. | Confirmed |
| D-03 | User onboarding | Disable public self-registration. **Admins invite users by email**, and invited users set their own password securely. | Confirmed |
| D-06 | Developer ticket visibility | **Developers can view all tickets in their assigned projects.** Viewing does not automatically grant action permissions; every action is separately permission-checked on the server. | Confirmed |
| D-08 | Invalid ticket outcome | Use a separate **`closed_invalid`** terminal ticket status (distinct from normal `closed`). | 2026-12-24 |
| D-09 | Ticket ownership | **One primary developer owner per ticket** at a time. (Optional watchers/collaborators remain separate if needed.) | 2026-12-24 |
| D-14 | Chat member removal | Once removed from a group, a user **immediately loses access to all past and future messages** in that group. Enforce on the server side (not just hidden in the UI). Retained messages remain stored per retention/audit policy. | Confirmed |
| D-14b | Chat member re-added | If a removed user is later **re-added** to a chat group, they **must only see messages sent after they rejoin** (enforced via `history_access_from`). | 2026-12-24 |
| D-15 / D-16 / D-24 | Simple v1 chat scope | V1 discussion groups use **simple plain-text messaging with polling**, sender name, timestamp, basic unread indication, and optional `#PRJ-101` ticket references. **Deferred from v1:** attachments, replies/threads, `@mentions`, emoji reactions, per-message read receipts, typing indicators, message editing/soft-deletion, advanced message search, and Reverb/WebSocket servers. | 2026-12-24 |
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
| D-04 | Multi-role permission union vs. explicit deny | Union of assigned roles; no explicit deny in v1 | Phase 1 / Phase 2 |
| D-05 | Global vs. project-scoped permission precedence | Project membership required for project data; global Super Admin bypass explicitly enumerated and audited | Phase 2 |
| D-07 | Ticket editable fields per status (plus whether `draft` state is needed) | QA can edit title/description/attachments while unpicked/open; locked once resolved/closed; decide if `draft` status is needed | Phase 3 |
| D-08b | Reopening `closed_invalid` & metrics handling | Decide whether `closed_invalid` can be reopened with `ticket.reopen_closed`, and confirm it is tracked separately from normal cycle time | Phase 3 / Phase 7 |
| D-10 | Reverification when original QA tester is unavailable | QA Head may reassign reverification with mandatory recorded reason | Phase 3 |
| D-11 | Workflow versioning & in-flight tickets | Pin immutable workflow version on each ticket/instance; manual migration only | Phase 4 |
| D-12 | Approval completion rules (`any-one-of` / `all-of`) | `any-one-of` completes on first approval; `all-of` requires every approver | Phase 4 |
| D-13 | SLA escalation & missing approver fallback | Escalate to configured target (never auto-approve); fall back to QA Head / Project Admin if reporting manager or role member is missing | Phase 4 |
| D-16b | Attachment allowlists & quotas for tickets and releases | Private storage, verified MIME, max 5 files / 20 MB per file on tickets (configurable) | Phase 3 / Phase 6 |
| D-17 | Rich-text editor & HTML sanitizer package | Tiptap (or equivalent maintained editor) + server-side `symfony/html-sanitizer` allowlist | Phase 3 |
| D-18 | Default severity/priority levels, SLA durations & display timezone | UTC in DB; e.g., `Asia/Kolkata` display timezone; configurable Critical/High/Medium/Low & P1–P4 | Phase 2 / Phase 7 |
| D-19 / D-20 | Analytics formulas & 3-month baseline | Document exact numerator/denominator and cohort window rules; establish baseline manually or by import | Phase 7 |
| D-21 | Export scope & audit | Export only authorized rows/fields; record every CSV/Excel/PDF export in `audit_logs` | Phase 7 |
| D-22 | Data retention schedule | Define retention durations for audit logs, chat messages, and uploaded files | Before production |
| D-STATE | `picked` modeling choice | Treat `picked` as an explicit ticket status (matching state diagram in `02_architecture/01_TECHNICAL_ARCHITECTURE.md`) | Phase 3 |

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
