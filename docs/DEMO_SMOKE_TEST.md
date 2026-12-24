# Public Demo Smoke Test Report

- **Test Date:** `2026-12-24` (UTC `15:13–15:21`)
- **Public Tunnel URL:** `https://<tunnel-hostname>.trycloudflare.com` (ephemeral Cloudflare Quick Tunnel — omitted from version control because Quick Tunnel URLs rotate on restart)
- **Origin:** `http://127.0.0.1:8123` (PHP `8.4.29`, `APP_ENV=demo`, `APP_DEBUG=false`, 4 workers)
- **Tunnel Binary:** `cloudflared 2026.12.2` (Darwin arm64, SHA-256 verified)
- **Browser Engine:** Headless Brave Browser (`159.1.101.67`) over CDP (strict TLS, no cert-bypass flags)
- **Overall Result:** **36 / 36 checks passed** — zero mixed content, zero console JS errors, zero failed network requests.

## 1. Transport, Assets & Endpoint Hardening (`curl` over HTTP/2 TLS)

| Check | Result | Evidence |
|---|---|---|
| `/` root redirect | PASS | `HTTP/2 302` → `https://<tunnel-hostname>.trycloudflare.com/login` |
| `/login` HTTPS | PASS | `HTTP/2 200`, Cloudflare edge TLS (`cf-ray` header present) |
| Session cookie flags | PASS | Demo session cookie (`secure; httponly; samesite=lax; Max-Age=7200`) |
| Mixed content in login HTML | PASS | None |
| `/.env` blocked | PASS | `HTTP 404` |
| `/.env.demo` blocked | PASS | `HTTP 404` |
| `/composer.json` blocked | PASS | `HTTP 404` |
| `/storage/app/demo-private/` blocked | PASS | `HTTP 403` |
| `/storage/logs/laravel.log` blocked | PASS | `HTTP 403` |
| `/up` health check | PASS | `HTTP 200` |
| `/register` public signup disabled | PASS | `HTTP 404` |
| Vite production CSS asset | PASS | `HTTP 200` (`app-DfUO7qZg.css`, `86020` bytes) |

## 2. End-to-End Browser Verification (All Roles)

| # | Check | Result | Details |
|---|---|---|---|
| 1 | Login page loads over HTTPS | PASS | `HTTP 200`, `https://` origin |
| 1b | Login mobile viewport fit (`390×844`) | PASS | No horizontal overflow |
| 2 | Unauthenticated private attachment blocked | PASS | `/attachments/1/download` redirected to `/login` |
| 3 | Invalid login rejected | PASS | Stays on `/login` with validation error |
| 4 | Super Admin login & `/home` | PASS | Global admin dashboard rendered |
| 4b | Audit Trail moved to left sidebar | PASS | Sidebar link present; feed absent on `/home` |
| 5 | Super Admin `/admin/users` | PASS | Synthetic demo users listed |
| 5b | Super Admin `/admin/roles` | PASS | Role & permission matrix rendered |
| 6 | Super Admin `/admin/audit-logs` | PASS | Real generated audit entries visible |
| 7 | D-05: Super Admin blocked from project tickets | PASS | `/projects/1/tickets` → `HTTP 403` |
| 7b | D-05: Super Admin blocked from project chat | PASS | `/projects/1/chat` → `HTTP 403` |
| 8 | QA Manager login, `/home` & `/projects` | PASS | Sees both `DEMO` & `BILL` |
| 8b | QA Manager blocked from `/admin/audit-logs` | PASS | `HTTP 403` |
| 9 | Approval Inbox shows pending `DEMO-4` | PASS | `HTTP 200` |
| 10 | Ticket list shows `DEMO-1..6` (isolated) | PASS | `BILL-1` excluded |
| 10b | Livewire interactive search over HTTPS | PASS | Filters to `DEMO-2` via `/livewire/update` |
| 11 | Ticket detail `DEMO-2` | PASS | Rich text, attachment & 3 test cases visible |
| 12 | Authorized ticket attachment download | PASS | `HTTP 200`, `X-Content-Type-Options: nosniff`, `attachment` disposition |
| 12b | Authorized execution PNG preview | PASS | `HTTP 200`, `image/png`, `CSP: default-src 'none'; sandbox` |
| 12c | Authorized release attachment download | PASS | `HTTP 200`, `text/plain; charset=utf-8` |
| 13 | Project Testing Overview & Workload | PASS | Shows both Tester A & Tester B |
| 14 | Releases list (`v2.3.0..v2.6.0`) | PASS | `HTTP 200` |
| 14b | Release `v2.4.0` detail + attachment | PASS | `release-notes-v2.4.0.txt` visible |
| 15 | Analytics page | PASS | `HTTP 200` |
| 15b | Analytics CSV export | PASS | `HTTP 200`, `text/csv; charset=UTF-8`, `1271` bytes |
| 16 | Project Chat messages | PASS | Synthetic messages & ticket refs visible |
| 17 | Responsive fit on `DEMO-2` | PASS | Desktop `1440×900` & Mobile `390×844` fit cleanly |
| 18 | QA Tester A `/home` & `/projects` scoping | PASS | Sees `DEMO` only (`BILL` hidden) |
| 18b | Tester A blocked from `BILL` project | PASS | `/projects/2` → `HTTP 403` |
| 19 | Tester A My Test Cases | PASS | Multiple assigned cases (`DEMO-TC-3`, `DEMO-TC-4`) |
| 19b | Tester A Notifications | PASS | Real generated notifications rendered |
| 19c | Tester A blocked from `/admin/audit-logs` | PASS | `HTTP 403` |
| 19d | QA Tester B login & assigned cases | PASS | Sees `DEMO-TC-5` |
| 20 | Zero mixed-content requests | PASS | `0` |
| 20b | Zero console JS errors | PASS | `0` |
| 20c | Zero failed network requests | PASS | `0` |

## 3. Initial Run Note (Test Harness Quirk)

On the first automated pass (`32/36`), check #2 (`fetch('/attachments/1/download')` while logged out) stored Laravel's `url.intended` session key, causing the subsequent Super Admin login to redirect directly to `/attachments/1/download` (correctly enforcing D-05). Clearing cookies after check #2 and checking `/projects` for project-name scoping resolved all 4 assertions (`36/36` passing). No application code changes were required.

## 4. Database Isolation Verification

| Database | `users` | `projects` | `tickets` | `test_cases` | `test_executions` | `attachments` | `releases` | `audit_logs` |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| `qa_bug_collaboration` (dev, **untouched**) | 1 | 2 | 1 | 0 | 0 | 0 | 0 | 20 |
| `qa_bug_collaboration_demo` (demo, least-privilege user) | 4 | 2 | 7 | 7 | 5 | 5 | 4 | 65 |

The dedicated demo MySQL user grants were verified as **only** `USAGE ON *.*` and `ALL PRIVILEGES ON qa_bug_collaboration_demo.*`.

## 5. Regression Suite

- `vendor/bin/pint --test bootstrap/app.php config/filesystems.php` → **passed**
- `php84 artisan test` → **78/78 passed** (`668` assertions, `6024ms`)
