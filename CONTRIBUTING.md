# Contributing

Thank you for contributing to the **QA Management Platform**.

## Workflow

1. Create a focused feature or fix branch from the active development branch.
2. Keep changes minimal, readable, and aligned with existing architecture in `docs/DECISIONS.md` and `docs/02_architecture/01_TECHNICAL_ARCHITECTURE.md`.
3. Never commit secrets, `.env` files, database dumps, uploaded attachments, logs, or demo credentials.

## Local Checks Before Opening a PR

Run these checks before submitting changes:

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

## Security & Architecture Guardrails

- All authorization checks must go through `PermissionScopeService`, `ProjectScopeResolver`, and explicit Policies — never add an unrestricted `Gate::before`.
- Preserve project membership isolation and append-only audit/approval/execution histories.
- Use additive database migrations only; never modify previously applied migrations.
- Sanitize rich-text input server-side and keep uploaded attachments strictly in private storage.

## Reporting Security Issues

If you discover a security vulnerability, please report it privately to the repository maintainer instead of opening a public issue.
