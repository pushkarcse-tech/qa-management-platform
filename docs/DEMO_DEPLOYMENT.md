# Public Demo Deployment — Cloudflare Quick Tunnel

This guide documents the zero-cost public demonstration setup for the **QA Bug Collaboration** platform using a local macOS origin and **Cloudflare Quick Tunnel** (`trycloudflare.com`).

> [!IMPORTANT]
> Cloudflare Quick Tunnel is a **temporary demonstration channel** with no SLA or uptime guarantee. It must **never** be used for production traffic or pointed at the development database (`qa_bug_collaboration`).

## 1. Architecture Overview

```mermaid
flowchart LR
    U["External Evaluator (HTTPS)"] --> CF["Cloudflare Edge TLS (trycloudflare.com)"]
    CF -->|"QUIC Tunnel (cloudflared)"| O["Local PHP 8.4 Server (127.0.0.1:8123)"]
    O -->|"APP_ENV=demo (.env.demo)"| DB[("MySQL 8: qa_bug_collaboration_demo")]
    O -->|"FILESYSTEM_PRIVATE_ROOT"| FS["storage/app/demo-private/"]
```

- **Hosting Cost:** \$0 (runs on local MacBook with free account-less Cloudflare Quick Tunnel).
- **Origin Binding:** Strictly loopback (`127.0.0.1:8123`), never bound to `0.0.0.0` or exposed directly on the LAN.
- **Database Isolation:** Dedicated MySQL 8 database (`qa_bug_collaboration_demo`) accessed by a dedicated least-privilege MySQL user (`qa_demo@127.0.0.1`) with **zero** grants on `qa_bug_collaboration`.
- **Storage Isolation:** Private uploaded files are stored under `storage/app/demo-private/` via `FILESYSTEM_PRIVATE_ROOT` (separate from development `storage/app/private/`).
- **Proxy Trust:** `bootstrap/app.php` trusts forwarded headers strictly from loopback proxies (`127.0.0.1`, `::1`), ensuring HTTPS URL generation and `SESSION_SECURE_COOKIE=true` without exposing header-spoofing risk.

## 2. Prerequisites (Verified Environment)

- **PHP 8.4:** `"$HOME/Library/Application Support/Herd/bin/php84"` (`8.4.29`)
- **MySQL 8.0.40:** `/Users/Shared/DBngin/mysql/8.0.40_arm64/bin/mysql` (port `3306`)
- **Node.js (Vite 8 builds):** `"$HOME/Library/Application Support/Herd/config/nvm/versions/node/v26.15.1/bin"`
- **cloudflared (arm64):** `/usr/local/bin/cloudflared` (`2026.12.2`, installed from the official Cloudflare Darwin arm64 release tarball with SHA-256 verification)

## 3. Code Changes Required for Demo Isolation

Only two minimal, environment-driven configuration lines exist in version control:

1. `bootstrap/app.php`: `$middleware->trustProxies(at: ['127.0.0.1', '::1']);`
2. `config/filesystems.php`: `'root' => env('FILESYSTEM_PRIVATE_ROOT', storage_path('app/private'))` on the `local` disk.

No product business logic, permissions, routes, or UI components were altered.

## 4. Database & Environment Isolation

### Dedicated Database & Least-Privilege User

```sql
CREATE DATABASE IF NOT EXISTS qa_bug_collaboration_demo
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'qa_demo'@'127.0.0.1' IDENTIFIED BY '<strong-random-password>';
GRANT ALL PRIVILEGES ON qa_bug_collaboration_demo.* TO 'qa_demo'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Verify grants show **only** `USAGE ON *.*` and `ALL PRIVILEGES ON qa_bug_collaboration_demo.*`.

### Gitignored `.env.demo`

`.env.demo` is excluded by `.gitignore` (`.env.*`) and stored with mode `0600`. Key non-secret settings:

- `APP_ENV=demo`
- `APP_DEBUG=false`
- `APP_URL=https://<generated-hostname>.trycloudflare.com`
- `DB_DATABASE=qa_bug_collaboration_demo`
- `DB_USERNAME=qa_demo`
- `SESSION_DRIVER=database`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_HTTP_ONLY=true`
- `SESSION_SAME_SITE=lax`
- `SESSION_COOKIE=qa_demo_session`
- `CACHE_PREFIX=qa_demo_cache`
- `MAIL_MAILER=log`
- `FILESYSTEM_PRIVATE_ROOT=<project-root>/storage/app/demo-private`

> [!WARNING]
> Never commit `.env`, `.env.demo`, `APP_KEY`, database passwords, or synthetic account credentials to Git.

## 5. Migrations & Synthetic Data

Run migrations additively (**never** `migrate:fresh` or `db:wipe`):

```bash
APP_ENV=demo "$HOME/Library/Application Support/Herd/bin/php84" artisan migrate --force
APP_ENV=demo "$HOME/Library/Application Support/Herd/bin/php84" artisan db:seed --class=RoleAndPermissionSeeder --force
```

Synthetic demo dataset seeded exclusively via real application Actions/Services:

- **4 synthetic accounts:** 1 global-only Super Admin (0 project memberships), 1 QA Manager (`DEMO` + `BILL`), 2 QA Testers (`DEMO` only).
- **2 isolated projects:** `DEMO` (`CloudCart Web QA`) and `BILL` (`Billing Portal QA`).
- **7 tickets** spanning `closed`, `approved` (active testing & ready), `pending_review`, `needs_clarification`, `rejected`, plus isolated `BILL-1`.
- **7 test cases** (including many-to-one tester assignment) and **5 test executions** (`Pass`, `Fail` + retest requested, `Blocked`, accepted runs).
- **4 releases** (`released`, `in_progress`, `planned`, `draft`), **5 private attachments** (UUID-named in `storage/app/demo-private/`), **4 project chat messages**, **50 notifications**, and **65 audit trail records**.

## 6. Security Controls Verified

- `APP_DEBUG=false` (no stack traces or Ignition pages).
- Public registration disabled (`/register` → `404`).
- `/.env`, `/.env.demo`, `/composer.json` → `404`; `/storage/app/demo-private/` & `/storage/logs/laravel.log` → `403`.
- Secure, HttpOnly, SameSite=Lax session cookies (`qa_demo_session`).
- Zero mixed-content requests; all redirects, livewire updates, and Vite assets served over HTTPS.
- `MAIL_MAILER=log` prevents accidental outbound emails.
- No CSRF, policy, or permission bypasses.
