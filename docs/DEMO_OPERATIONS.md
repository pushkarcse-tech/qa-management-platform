# Public Demo Operations Runbook

Exact commands verified on this MacBook to start, inspect, restart, and stop the isolated Cloudflare Quick Tunnel demo.

## 1. Check Prerequisites

Confirm DBngin MySQL (`127.0.0.1:3306`) is running and Vite assets are built:

```bash
ls -la public/build/manifest.json
lsof -iTCP:3306 -sTCP:LISTEN
```

Verify `.env.demo` points to `qa_bug_collaboration_demo` (never prints secrets):

```bash
APP_ENV=demo "$HOME/Library/Application Support/Herd/bin/php84" -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo "env=".app()->environment()." debug=".(config("app.debug")?"true":"false")." db=".config("database.connections.mysql.database")." url=".config("app.url")."\n";
'
```

## 2. Starting the Demo

Always start the **Cloudflare Quick Tunnel first** so you receive the generated `trycloudflare.com` HTTPS hostname.

### Step A — Start Cloudflare Quick Tunnel

```bash
/usr/local/bin/cloudflared tunnel --url http://127.0.0.1:8123 --no-autoupdate
```

Copy the generated `https://<random-words>.trycloudflare.com` URL printed in the startup banner.

### Step B — Update `.env.demo` `APP_URL`

Replace `APP_URL` in `.env.demo` (keep `chmod 0600`) with the newly generated URL:

```bash
"$HOME/Library/Application Support/Herd/bin/php84" -r '
$url = $argv[1];
$c = file_get_contents(".env.demo");
$c = preg_replace("/^APP_URL=.*$/m", "APP_URL={$url}", $c);
file_put_contents(".env.demo", $c);
chmod(".env.demo", 0600);
' "https://<new-hostname>.trycloudflare.com"
```

### Step C — Start the Isolated Loopback Demo Server

Run strictly from `public/` on `127.0.0.1:8123` with `APP_ENV=demo` and `PHP_CLI_SERVER_WORKERS=4`:

```bash
cd public && APP_ENV=demo PHP_CLI_SERVER_WORKERS=4 \
  "$HOME/Library/Application Support/Herd/bin/php84" \
  -S 127.0.0.1:8123 \
  ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

> [!NOTE]
> Because `PHP_CLI_SERVER_WORKERS=4` runs 4 concurrent worker processes, Livewire updates, CSS/JS assets, and image previews do not block each other.

## 3. Stopping the Demo

Stop both background processes cleanly:

```bash
pkill -f "cloudflared tunnel --url http://127.0.0.1:8123"
pkill -f "127.0.0.1:8123"
```

Confirm port `8123` is released:

```bash
lsof -iTCP:8123 -sTCP:LISTEN || echo "Demo server stopped cleanly"
```

## 4. Rotating Demo Hostnames

Each time `cloudflared tunnel --url http://127.0.0.1:8123` is restarted, Cloudflare issues a **new** random `trycloudflare.com` hostname. Always repeat **Step B** (update `.env.demo` `APP_URL`) and **Step C** (restart the PHP server) so redirects, Livewire requests, and session cookies match the active URL.

## 5. Health & Quick Diagnostics

- **Health endpoint:** `curl -sS -o /dev/null -w "%{http_code}\n" https://<hostname>.trycloudflare.com/up` (expect `200`).
- **Login redirect:** `curl -sS -D - -o /dev/null https://<hostname>.trycloudflare.com/` (expect `HTTP/2 302` to `https://<hostname>.trycloudflare.com/login`).
- **Demo logs:** `tail -n 50 storage/logs/laravel.log` (note `LOG_LEVEL=warning` in `.env.demo`).
- **Metrics (loopback only):** `http://127.0.0.1:20241/metrics`.

## 6. Known Limitations

- The demo stays online **only while this MacBook is awake, connected to the internet, and both processes are running**.
- MacBook sleep, reboot, or network change interrupts the tunnel and generates a new URL on restart.
- `cloudflared` quick tunnels have no uptime SLA and may rate-limit heavy automated traffic.
- Synthetic demo data is mutated live if evaluators create/edit tickets or send chat messages; Super Admin credentials must **never** be shared publicly with ordinary evaluators.
- `MAIL_MAILER=log`: invitation/reset emails are written to the log rather than delivered externally.
