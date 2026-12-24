# Security Requirements & Verification Plan

Security is a system property, not a prompt or a checklist that can be assumed complete. All requirements below must be implemented and tested.

## 1. Identity and sessions
- Use Laravel Fortify for authentication (public registration disabled; no mandatory 2FA/MFA); do not hand-roll password authentication (confirmed `D-PHASE1-AUTH`).
- Admin-managed email invitations use **72-hour, single-use, hashed tokens**; mark email verified upon invitation acceptance.
- Minimum **12-character passwords**; hash passwords with Laravel's configured secure hasher.
- Initial Super Admin provisioned via interactive **`app:create-super-admin`** command (never hardcoded credentials).
- Rate-limit login, password reset and sensitive actions.
- Regenerate session ID after authentication and privilege changes.
- Invalidate sessions on logout, account deactivation and password reset as appropriate.
- Use secure, HttpOnly, SameSite cookies; Secure flag in HTTPS production.
- **120-minute idle session timeout** confirmed (`D-PHASE1-AUTH`); absolute session timeout may be added if needed.
- Mandatory MFA/2FA is not part of the approved v1 requirements. Keep login email/password-based; do not force an MFA enrollment or challenge.
- Avoid user enumeration in login/reset responses.

## 2. Authorization / RBAC
- Deny by default.
- Check permission on server for every read/write action.
- Check both permission and project membership/scope.
- UI hiding is usability only, never the security boundary.
- Use Laravel Policies/Gates and permission middleware.
- Ensure resource IDs cannot bypass scope (IDOR).
- Test direct HTTP requests and Livewire actions, not only visible buttons.
- **Confirmed D-04 (Permission union):** Effective permissions are the union of permissions granted by all roles assigned to a user. Do not add an explicit deny mechanism in v1. All permissions must still be checked server-side.
- **Confirmed D-05 (Global permission override):** Project membership is required to access project-scoped data. Super Admin may bypass project membership **only** for these explicitly enumerated global permissions: `user.manage`, `user.invite`, `role.manage`, `workflow.manage`, `project.create`, `project.archive`, `audit.view`, `project.member.manage` — never via an unrestricted or implicit bypass (such as a blanket `Gate::before` returning `true`). `project.member.manage` must **not** automatically grant access to project tickets, attachments, releases, or private chat history. Every privileged bypass must be permission-specific and recorded in `audit_logs`.
- Deactivation immediately revokes access.
- Log role, permission, project membership and workflow configuration changes.

## 3. Input and output
- Validate every request server-side with Form Requests or equivalent.
- Use Eloquent/query builder parameter binding; never concatenate user input into SQL.
- Escape output by default.
- Rich text must be sanitized server-side using **`symfony/html-sanitizer`** with a strict allowlist (confirmed D-17); validate URL schemes (`http`/`https`/`mailto`) and disallow scripts, event handlers, dangerous URLs and arbitrary embeds.
- Validate URL schemes for links.
- Protect against mass assignment using explicit fillable/guarded strategy and DTO/request allowlists.
- Add CSRF protection to state-changing browser requests.
- Apply rate limits to search, comments, chat posting, exports and uploads.

## 4. Uploads
- Private storage only.
- Allowlist extensions per upload context (confirmed D-16b): **Tickets** max 5 files / 20 MB each (`png`, `jpg`, `jpeg`, `webp`, `gif`, `pdf`, `txt`, `log`, `csv`, `json`, `mp4`, `zip`); **Releases** max 10 files / 25 MB each (same allowlist + non-macro `.docx`/`.xlsx`/`.pptx`). Block executables, scripts, `.html`, `.svg`, `.php`, `.sh`, `.exe`, and Office macros.
- Verify actual MIME from file bytes; do not trust filename or browser MIME.
- Enforce per-file, per-ticket, per-release and per-user quotas (chat attachments deferred from v1).
- Generate random storage names.
- Reject executable/script formats and unsafe archives; **ZIP files are download-only and never extracted**.
- Malware scanning (e.g., ClamAV) deferred until production planning (`D-16b` / `D-HOST`).
- Authorize every file preview/download/delete.
- Do not render uploaded HTML/SVG or other active content inline.
- Protect image/video/PDF previews with safe content disposition and content security controls.
- Audit upload, download and deletion.

## 5. Group discussions / polling (v1)
- Keep v1 communication simple: plain-text messaging with polling; no attachments, replies, mentions, reactions, or Reverb/WebSockets.
- Never trust a client-provided group ID or ticket ID without server-side relationship checks.
- Limit message size and frequency; escape plain text on output.
- A removed group member must immediately lose access to **all** group messages, including historical messages, and future messages.
- If a removed member is later **re-added** to the group, enforce `created_at >= history_access_from` server-side so they only see messages sent after they rejoin.
- Removing a user from a **project** must immediately revoke access to its tickets, attachments, releases, and discussion groups.
- Enforce membership on every server-side history/message endpoint (not only in the UI). Do not leak secrets, private file paths, or unnecessary personal data in responses.

## 6. Workflow integrity
- State transitions only through centralized domain actions.
- Validate transition from current state under transaction/row lock.
- Require mandatory reason/comment/evidence.
- Prevent replay/double-submit and duplicate approval actions.
- Approval delegation must be explicit, time-bounded if appropriate, auditable and permission-checked.
- SLA escalation never auto-approves; missing or inactive approvers trigger an explicit fallback and audit record (confirmed D-13).
- Workflow versions are immutable once published and pinned to approval instances; edits affect future instances only (confirmed D-11).
- Approval completion (`any-one-of` / `all-of`) executes in DB transactions with row locks; rejection/send-back stops the step with a mandatory comment (confirmed D-12).

## 7. Secrets and deployment
- Never commit `.env` or secrets.
- Use environment-specific secret management.
- Production: `APP_DEBUG=false`, HTTPS, secure cookies, least-privilege DB account.
- Restrict database/network access; do not expose DB publicly.
- Use separate credentials for app, backup and operations.
- Encrypt backups and test restoration.
- Keep PHP, Laravel and Composer dependencies patched.
- Run dependency audit tools in CI.
- Configure security headers and an appropriate Content Security Policy after testing compatibility.
- Protect health/debug endpoints and administrative routes.

## 8. Audit integrity
- Record actor, action, subject, timestamp, IP, user agent, request/correlation ID and relevant before/after values.
- Do not store passwords, tokens, raw secrets or full sensitive file contents in logs.
- Append-only application behavior.
- Restrict audit viewing to explicit permissions.
- Define retention and access policy.
- For stronger tamper evidence, export audit stream to a separately controlled log destination; DB-only logs are not tamper-proof against DB administrators.

## 9. Security test cases (minimum)
- Unauthenticated user cannot access protected routes.
- User with no project membership cannot enumerate project/ticket IDs.
- QA user cannot call developer resolve endpoint directly.
- Developer cannot reverify own ticket unless explicitly permitted.
- User cannot change `raised_by`, `current_assignee_id`, status or role through mass assignment.
- User cannot fetch another group's private attachment by guessing URL.
- Removed group member cannot subscribe to channel or read new messages.
- Duplicate simultaneous pick requests result in one successful owner.
- Invalid transition returns controlled 409/422 and changes nothing.
- XSS payload in ticket description/comment/chat is inert.
- SQL injection payload is treated as data.
- Upload spoofing (extension/MIME mismatch) is rejected.
- Login/password-reset brute force is throttled.
- Deactivated account loses existing sessions.
- Export cannot include records outside authorized project scope.
- Audit records are created for sensitive changes.

## 10. Release gate

No production release until:
- All critical/high security tests pass.
- No known critical/high dependency vulnerabilities remain without documented exception.
- Authorization tests cover every permission-protected module.
- Backup restore has been demonstrated.
- HTTPS and production debug settings are verified.
- Independent review of authentication, RBAC, uploads, chat channels and workflow transitions is complete.
