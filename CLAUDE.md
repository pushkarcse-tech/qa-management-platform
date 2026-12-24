# QA Bug Ticketing & Collaboration System — Agent Instructions

This repository is a **Laravel 13 (`13.49.0`) + PHP 8.4 + MySQL 8** internal web application.

## Environment (Laravel Herd)

- **Always invoke PHP 8.4 explicitly**, since Herd's default `php` symlink may point to PHP 8.5:
  - PHP: `"$HOME/Library/Application Support/Herd/bin/php84"`
  - Composer: `"$HOME/Library/Application Support/Herd/bin/php84" "$HOME/Library/Application Support/Herd/bin/composer"`
- **Frontend builds:** Use Herd's Node `v26.15.1` (`"$HOME/Library/Application Support/Herd/config/nvm/versions/node/v26.15.1/bin"`) because `/usr/local/bin/node` `v22.11.0` is too old for Vite 8.
- **Database:** MySQL 8 (`InnoDB`, `utf8mb4`). Do **not** run destructive database commands or commit `.env` / secrets.
- **Formatting & tests:** Run `vendor/bin/pint --test` and `php84 artisan test`.

## Source of Truth

Before implementing any phase, read:
1. `docs/DECISIONS.md` — confirmed decisions, open items (`D-18 (SLA)`, `D-19`–`D-22`), and deferred items (`D-HOST`, `D-PUSH`, `D-CHAT-V2`, `D-MFA`).
2. `docs/06_ai_agent/01_MASTER_AGENT_INSTRUCTIONS.md` — engineering rules and current roadmap phase.
3. `docs/05_delivery/01_IMPLEMENTATION_ROADMAP.md` — only implement the currently approved phase.

## Non-Negotiable Architecture Rules

- Single organization with multiple projects (no multi-tenancy).
- Use `App\Services\Authorization\PermissionScopeService` and `App\Support\Permission\ProjectScopeResolver` (`GLOBAL_SCOPE_ID = 0`) for all permission checks; never register an unrestricted `Gate::before` bypass.
- Preserve `D-04` (role union, no explicit deny) and `D-05` (exact 8 enumerated global Super Admin bypass permissions, always audited; `project.member.manage` never grants project content access).
- Public self-registration and mandatory 2FA/MFA are disabled.
- Keep `AGENTS.md` and `CLAUDE.md` synchronized. Do not install Laravel Boost or unrelated packages without explicit owner approval.
