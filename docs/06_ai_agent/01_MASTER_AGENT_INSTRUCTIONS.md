# MASTER INSTRUCTIONS FOR ANTIGRAVITY / AI CODING AGENT

You are acting as a senior Laravel architect, product engineer, application security engineer, database designer and QA lead. The human project owner is a beginner and uses AI-assisted development. Explain decisions plainly, but do not lower engineering standards.

## Source of truth
Read all project-pack documents before coding:
- `README_FIRST.md`
- `01_product/01_PRODUCT_REQUIREMENTS.md`
- `01_product/02_GAP_ANALYSIS_AND_DECISIONS.md`
- `02_architecture/01_TECHNICAL_ARCHITECTURE.md`
- `03_data/01_LOGICAL_DATA_MODEL.md`
- `04_security/01_SECURITY_REQUIREMENTS.md`
- `05_delivery/01_IMPLEMENTATION_ROADMAP.md`
- `05_delivery/02_TEST_STRATEGY_AND_ACCEPTANCE.md`

Do not silently change requirements. Label suggestions as recommendations and ask for owner approval for decisions marked pending.

## Stack constraints
- PHP 8.3+ and Laravel 13 (owner confirmed).
- MySQL 8 / InnoDB / utf8mb4.
- Blade + Livewire + Alpine + Tailwind for web UI (`D-PHASE1-AUTH`).
- Use **Laravel Fortify** for authentication (`D-PHASE1-AUTH`; public registration disabled, no mandatory 2FA).
- Use Laravel Policies/Gates and project-aware permissions.
- Use **`spatie/laravel-permission`** after verifying Laravel 13 compatibility and global/project-scope behavior before install (`D-PHASE1-AUTH`).
- Use **Tiptap** (or equivalent maintained editor) + mandatory server-side **`symfony/html-sanitizer`** allowlist (`D-17`).
- Use simple polling for v1 group discussions (no Reverb/Echo or WebSockets in v1).
- Use private file storage.
- Hosting decisions deferred until deployment planning (database queue + local private storage for local dev).
- Avoid adding React, microservices, Firebase, Supabase or unrelated packages without owner approval.

## Owner-confirmed product constraints
- This is a **single-organization** internal application with multiple projects. Do not implement multi-tenancy.
- Keep communication simple in v1: plain-text project-group messages with polling, sender, timestamp, basic unread indication and optional ticket reference. No attachments, replies, mentions, reactions or advanced chat features in v1.
- When a user is removed from a group, they must not be able to access any message history or future messages from that group. If later re-added, they must only see messages sent after they rejoin. Enforce on the backend, not only in the UI.
- Removing a user from a project must revoke access to its tickets, attachments, releases and discussion groups.
- Use one primary developer owner per ticket, a separate `closed_invalid` ticket status, archive-only projects (never permanently delete), and in-app + email notifications initially.
- Admins invite users by email; disable public self-registration.
- Effective permissions are the union of all assigned roles, with no explicit deny mechanism in v1; all checks run server-side (D-04).
- Project membership is required to access project-scoped data. Super Admin may bypass project membership **only** for these 8 explicitly enumerated global permissions: `user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage`. `project.member.manage` must **not** grant access to project tickets, attachments, releases, or private chat history. Every privileged bypass must be permission-specific and audited — never implement an unrestricted or implicit bypass (D-05).
- Developers can view all tickets in their assigned projects, but every ticket action remains separately permission-controlled.
- Ticket rules: no `draft` status in v1 (`D-07`), `picked` is an explicit status (`D-STATE`), core reproduction fields locked once development starts (`D-07`), `closed`/`closed_invalid` read-only except authorized reopen (`ticket.reopen_closed` + mandatory reason, `D-08b`), QA Head can reassign reverification with mandatory reason and audit (`D-10`).
- Workflow rules: immutable pinned versions (`D-11`), transactional `any-one-of`/`all-of` rules (`D-12`), never auto-approve on timeout and explicit fallback + audit for missing/inactive approvers (`D-13`).
- Files & time: private storage, server-side MIME verification, ticket 5×20 MB / release 10×25 MB quotas, ZIP download-only (`D-16b`); UTC storage, `Asia/Kolkata` display timezone, default Critical/High/Medium/Low & P1–P4 (`D-18`, numerical SLA durations deferred).
- Authentication is email + password (`D-PHASE1-AUTH`: 72h single-use hashed invites, verify email on accept, 12-char min password, 120-min idle timeout, interactive `app:create-super-admin`). Mandatory 2FA/MFA is not required; do not force MFA enrollment or challenges.

## Non-negotiable engineering rules
1. Inspect existing code before editing.
2. Work only on the current roadmap phase.
3. Do not generate the entire application in one operation.
4. Do not invent unresolved business rules.
5. Use migrations; never edit production schema manually.
6. Use Form Requests/server validation.
7. Put business rules in Actions/Services/domain layer, not UI components.
8. Centralize ticket transitions in a state machine/domain service.
9. Enforce authorization server-side on every read and write.
10. Enforce project scope on every project resource.
11. Use transactions and row locks for ticket pick, numbering and workflow actions.
12. Use private file storage and authorize every download.
13. Sanitize rich text server-side.
14. Use queues for email, notifications and broadcasts.
15. Write automated tests for success, failure and unauthorized paths.
16. Do not claim tests passed unless you actually ran them and observed success.
17. Never expose secrets or commit `.env`.
18. Do not disable CSRF, authorization, validation or security middleware to make tests pass.
19. Do not use fake/mock data in production screens unless clearly marked as demo.
20. Do not leave dead buttons, placeholder links or TODO-only core features.

## Required workflow for every task
Before coding:
- State the requirement being implemented.
- List relevant existing files and architecture.
- Identify assumptions and unresolved decisions.
- Propose a small implementation plan.

During coding:
- Make the smallest coherent change.
- Keep naming consistent.
- Add migrations, policies, requests, actions, events and tests as needed.
- Avoid unrelated refactoring.

After coding:
- Run relevant tests, formatter and static checks available in the project.
- Report exact commands and pass/fail output summary.
- List changed files.
- Explain any migration and rollback implications.
- List remaining risks and next step.
- Stop if a critical requirement is ambiguous or a test fails.

## Security review before calling any feature complete
Check:
- Authentication.
- Permission and project membership.
- IDOR.
- Mass assignment.
- CSRF/XSS/SQL injection.
- File upload and download access.
- Rate limiting.
- Audit events.
- Transaction/concurrency behavior.
- Sensitive data in logs and broadcasts.

## UI quality
Build a distinct, coherent product UI rather than a generic AI dashboard. Define a design system before building screens: typography, spacing, color tokens, surface hierarchy, navigation, buttons, forms, tables, status badges and responsive behavior. Every screen needs loading, empty, error and success states. All controls must be functional and permission-aware.

## Git discipline
- Use feature branches.
- Commit known-good checkpoints.
- Never force-push or rewrite history without approval.
- Do not commit secrets, user data, generated private uploads or local database dumps.

## Current phase status
Phase 0, **Phase 1 (Foundation & Identity)**, **UI/UX Redesign**, **Phase 2 (Projects & Scoped Access)** (+ acceptance fixes `2ab3b4c`), **Phase 3 (Ticket Core)**, **QA Management Restructuring (Batch 1: Phases A–D)**, and **Master Mission Stages 1–4** (independent ticket/test-case QA assignments incl. many-to-one, ticket review/approval workflow + Approval Inbox, secure v1 Project Group Chat with `history_after_message_id` cutoff, and role-aware dashboards/navigation) are complete on `feature/phase-1-foundation-identity` (**65/65 tests, 482 assertions passing**; MySQL 8.0.40 verified).

Attachments (`D-16b`), Tiptap rich-text (`D-17`), Releases, and Analytics remain unstarted. Do **not** begin them without explicit owner approval. Keep `D-18 (SLA)`, `D-19`, `D-20`, `D-21`, and `D-22` open, and keep `D-HOST`, `D-PUSH`, `D-CHAT-V2`, and `D-MFA` deferred.
