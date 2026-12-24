# Logical Data Model & Database Design

This is a logical model, not a ready-to-run SQL migration. Confirm the decision register before creating migrations.

## 1. Design principles

- InnoDB, utf8mb4, foreign keys and explicit indexes.
- Use bigint/unsigned IDs unless a documented reason requires UUID/ULID.
- Store timestamps in UTC.
- Use database transactions for multi-row business operations.
- Prefer normalized relational data; JSON only for flexible snapshots/metadata, not core relationships.
- Use soft deletes only where product behavior requires recovery/history. Do not soft-delete immutable audit history.
- Add unique constraints for business invariants, not just application validation.

## 2. Core tables

### Identity and authorization
- `users`: id, name, email (unique), password, is_active, reporting_manager_id nullable, email_verified_at, timestamps.
- `user_invitations`: id, email, token_hash (unique), invited_by, role_ids_json / project_assignments_json, expires_at, accepted_at nullable, revoked_at nullable, timestamps.
- `roles`, `permissions`, pivot tables as supported by selected RBAC package.
- Project/team scope support must be proven with package configuration and tests.
- `project_members`: project_id, user_id, project_role_id or role mapping, membership status, joined_at, removed_at. Removing a member immediately revokes access to that project's tickets, attachments, releases, and discussion groups.
- `user_notification_preferences`: user_id, event/channel preference.

### Projects and configurable taxonomies
- `projects`: id, name, code unique (locked once tickets exist), description, status (active/archived — **never hard-deleted**), archived_at nullable, start_date, timezone, timestamps.
- `project_ticket_counters`: project_id unique, next_number; updated under transaction lock.
- `project_modules`: project_id, name, code, is_active.
- `project_severities`, `project_priorities`, `project_environments`: project-scoped configurable values and sort order.

### Tickets
- `tickets`: id, project_id, ticket_no, title, description_html, module_id, severity_id, priority_id, environment_id nullable, build_version nullable, release_id nullable, status, raised_by, current_assignee_id nullable, reopen_count, raised_at, resolved_at nullable, closed_at nullable, workflow_version_id nullable, timestamps, deleted_at nullable.
- Unique `(project_id, ticket_no)`.
- `ticket_assignments`: ticket_id, from_user_id nullable, to_user_id, assigned_by, reason nullable, assigned_at, ended_at nullable.
- `ticket_status_history`: ticket_id, from_status nullable, to_status, actor_id, comment nullable, metadata JSON, created_at. Append-only by application policy.
- `ticket_comments`: ticket_id, user_id, body_html, parent_comment_id nullable, edited_at nullable, deleted_at nullable, timestamps.
- `ticket_attachments`: ticket_id, uploader_id, storage_disk, storage_path, original_name, detected_mime, size_bytes, checksum, created_at, deleted_at nullable.
- `ticket_validations`: ticket_id, developer_id, result, reason, decided_at.
- `ticket_watchers`: ticket_id, user_id, created_at.
- `ticket_mentions`: source_type, source_id, mentioned_user_id, created_at (ticket comments only in v1; must belong to the ticket's project).
- `saved_ticket_filters`: id, user_id, project_id nullable, name, filter_json, is_default, timestamps.
- `ticket_reverifications`: dedicated record for QA pass/fail, evidence, mandatory reassignment reason, and original/reassigned tester (`ticket_validations` covers developer valid/invalid decisions; required per confirmed D-10).
- Ticket `status` has **no `draft` status in v1** (confirmed D-07), treats **`picked` as an explicit status** (confirmed D-STATE), and includes a separate `closed_invalid` terminal outcome distinct from normal `closed` (confirmed D-08; reopening requires `ticket.reopen_closed` + mandatory reason per D-08b).
- `ticket_sequences` must not be implemented using MAX(ticket_no)+1.

### Workflow and approvals
- `workflows`: id, scope (global/project), project_id nullable, name, event_key, is_active.
- `workflow_versions`: workflow_id, version_number, definition_json, published_at, created_by; immutable after publication.
- `workflow_steps`: workflow_version_id, step_order, name, approver_type, approver_reference, approval_mode, timeout_hours, escalation_rule_json.
- `workflow_rules`: workflow_version_id, condition_json, priority, is_active.
- `approval_instances`: ticket_id, workflow_version_id, trigger_event, status, started_at, completed_at.
- `approval_step_instances`: approval_instance_id, step_id, status, due_at, completed_at.
- `approval_assignments`: step_instance_id, approver_user_id, delegated_from_user_id nullable, status.
- `approval_actions`: step_instance_id, actor_id, action, comment, acted_at.

Pin the workflow version to each instance/ticket so edits do not mutate in-flight approvals.

### Chat (simplified v1)
- `chat_groups`: id, project_id, name, created_by, timestamps.
- `chat_group_members`: group_id, user_id, group_role, joined_at, removed_at nullable, `history_access_from` (set to join/rejoin timestamp so **removed-and-re-added members only see messages sent after they rejoin**).
- `chat_messages`: id, group_id, sender_id, body (plain text), ticket_id nullable (must belong to the group's project), created_at.
- `chat_group_reads`: group_id, user_id, last_read_message_id nullable, updated_at; unique `(group_id, user_id)` for basic unread indication.
- *Deferred post-v1 (do not create in v1 migrations):* `reply_to_id`, `edited_at`, `deleted_at`, `chat_message_attachments`, `chat_message_reads`, `chat_message_reactions`.

### Releases
- `releases`: id, project_id, developer_id, version, title, release_date, change_log_html, test_guide_html, status, published_at, timestamps.
- `release_versions`: release_id, version_number, snapshot_json, edited_by, created_at.
- `release_modules`: release_id, module_id.
- `release_tickets`: release_id, ticket_id; unique pair.
- `release_attachments`: release_id, storage metadata.

### Notifications and audit
- Laravel `notifications` table.
- `notification_deliveries` optional delivery attempts/status/provider IDs.
- `audit_logs`: id, actor_id nullable, action, subject_type, subject_id, old_values JSON, new_values JSON, ip_address, user_agent, request_id, created_at. Append-only.
- `outbox_events` optional transactional outbox for reliable event publication.

### Analytics
- Start with queries over ticket history and assignments.
- Add `analytics_daily_project`, `analytics_daily_developer`, `analytics_daily_release` summary tables only after metric definitions and query profiling.

## 3. Relationships (high-level)

```mermaid
erDiagram
  USERS ||--o{ PROJECT_MEMBERS : joins
  PROJECTS ||--o{ PROJECT_MEMBERS : has
  PROJECTS ||--o{ TICKETS : contains
  USERS ||--o{ TICKETS : raises
  USERS ||--o{ TICKET_ASSIGNMENTS : assigned
  TICKETS ||--o{ TICKET_ASSIGNMENTS : has
  TICKETS ||--o{ TICKET_STATUS_HISTORY : records
  TICKETS ||--o{ TICKET_COMMENTS : has
  TICKETS ||--o{ TICKET_ATTACHMENTS : has
  PROJECTS ||--o{ WORKFLOWS : configures
  WORKFLOWS ||--o{ WORKFLOW_VERSIONS : versions
  TICKETS ||--o{ APPROVAL_INSTANCES : triggers
  PROJECTS ||--o{ CHAT_GROUPS : has
  CHAT_GROUPS ||--o{ CHAT_MESSAGES : contains
  CHAT_GROUPS ||--o{ CHAT_GROUP_MEMBERS : includes
  PROJECTS ||--o{ RELEASES : publishes
  RELEASES }o--o{ TICKETS : links
```

## 4. Index recommendations (validate with EXPLAIN)

- `tickets(project_id, status, created_at)`
- `tickets(project_id, current_assignee_id, status)`
- `tickets(project_id, severity_id, created_at)`
- `tickets(raised_by, created_at)`
- `ticket_status_history(ticket_id, created_at)`
- `ticket_assignments(ticket_id, assigned_at)`
- `chat_messages(group_id, created_at, id)`
- `chat_group_reads(user_id, group_id)`
- `approval_step_instances(status, due_at)`
- `releases(project_id, published_at)`
- `audit_logs(subject_type, subject_id, created_at)`
- Full-text indexes only after testing language/content expectations.

## 5. Integrity rules

- Ticket number unique within project.
- A ticket has at most one active primary assignment.
- Project module/severity/priority must belong to the same project as the ticket.
- A linked release must belong to the same project.
- A chat ticket reference must belong to the group's project.
- A user can act on a project resource only if active project membership permits it, or via one of the 8 explicitly enumerated global `Super Admin` permissions (`user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage`) whose bypass is recorded in `audit_logs` (confirmed D-05; `project.member.manage` does NOT grant access to tickets, attachments, releases, or private chat history; no unrestricted/implicit bypass).
- Effective permissions are the union of permissions granted by all assigned roles; do not add explicit-deny tables/columns in v1 (confirmed D-04).
- Workflow version used by an active approval instance cannot be modified.
- A closed ticket cannot be changed except through an explicitly authorized reopen command.
- Audit and status-history records cannot be edited/deleted through normal application actions.
