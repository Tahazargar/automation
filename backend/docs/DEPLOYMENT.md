# Production deployment

This guide deploys the API and the dashboard to a single Ubuntu VPS with
Docker Compose, Nginx, Let's Encrypt TLS and automatic renewals.

## Architecture

One domain serves both applications. Nginx terminates TLS and routes by path:

| Path | Upstream |
| --- | --- |
| `/api/*`, `/sanctum/*`, `/horizon*`, `/up` | Laravel via PHP-FPM (`app:9000`) |
| `/vendor/*`, `/favicon.ico`, `/robots.txt` | Laravel `public/` files |
| everything else | Next.js dashboard (`frontend:3000`) |

Serving both on one origin keeps the Sanctum SPA cookie flow same-site, so no
CORS or third-party-cookie handling is needed in production.

```
Internet ──▶ nginx (80/443, TLS, rate limits)
              ├── php-fpm "app"  ──▶ postgres, redis
              ├── "horizon"      ──▶ postgres, redis (queues)
              ├── "scheduler"    ──▶ postgres, redis (cron)
              └── "frontend"     ──▶ Next.js standalone server
```

Deployment orchestration lives in this repository because the two applications
are separate repositories; the dashboard is built from `../frontend`
(`FRONTEND_BUILD_CONTEXT`) or pulled as a prebuilt image (`FRONTEND_IMAGE`).

## 1. Server prerequisites

- Ubuntu 22.04 or 24.04, 2 vCPU / 4 GB RAM minimum (Chromium is memory hungry)
- A DNS `A` record for the domain pointing at the server's public IP
- SSH access with a sudo-capable user

## 2. Bootstrap the server

```bash
sudo bash scripts/setup-server.sh
```

It installs Docker Engine + Compose, enables UFW (22/80/443), creates the
`deploy` user, enables automatic security updates and prepares `/opt/crawler`.

## 3. Clone and configure

```bash
sudo -iu deploy
git clone <backend-repo-url> /opt/crawler
git clone <frontend-repo-url> /opt/frontend
cd /opt/crawler
cp .env.example .env
```

Set `FRONTEND_BUILD_CONTEXT=/opt/frontend` in `.env` (or leave the default
`../frontend` if the dashboard is checked out next to the backend).

### Production `.env` values

```dotenv
APP_NAME="Crawler Platform"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://crawler.example.com

DOMAIN=crawler.example.com
LETSENCRYPT_EMAIL=ops@example.com
FORCE_HTTPS=true
TRUSTED_PROXIES=*

FRONTEND_URL=https://crawler.example.com
CORS_ALLOWED_ORIGINS=https://crawler.example.com

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=crawler
DB_USERNAME=crawler
DB_PASSWORD=<strong-random-password>

REDIS_HOST=redis
REDIS_PASSWORD=<strong-random-password>   # use "null" to disable auth

SESSION_DRIVER=redis
SESSION_COOKIE=crawler_session
SESSION_DOMAIN=crawler.example.com
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SANCTUM_STATEFUL_DOMAINS=crawler.example.com

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-password>
MAIL_FROM_ADDRESS="no-reply@crawler.example.com"

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

HORIZON_ALLOWED_EMAILS=ops@example.com
FRONTEND_IMAGE=
FRONTEND_BUILD_CONTEXT=../frontend
```

Generate the application key once:

```bash
docker compose run --rm --no-deps app php artisan key:generate --show
# paste the printed base64:... value into APP_KEY
```

## 4. Issue the TLS certificate

```bash
bash scripts/init-letsencrypt.sh
```

The script boots Nginx with a throwaway certificate, requests the real one via
the ACME webroot challenge and reloads Nginx. Renewals run automatically in the
`certbot` container every 12 hours; Nginx reloads every 6 hours to pick up
renewed certificates. Use `LETSENCRYPT_STAGING=1` for a dry run.

## 5. Deploy

```bash
bash scripts/deploy.sh
```

The script pulls the latest code, builds the images, starts the stack, runs
migrations, syncs crawl services, restarts workers and verifies
`https://<DOMAIN>/up`.

Then open `https://<DOMAIN>` and register the first account.

## 6. Operations

```bash
bash scripts/logs.sh                 # all logs
bash scripts/logs.sh app horizon     # selected services
docker compose ps                    # container status
docker compose exec app php artisan crawl:sync-services
docker compose exec app php artisan crawl:dispatch-scheduled
docker compose exec horizon php artisan horizon:terminate   # restart workers
```

Horizon is available at `https://<DOMAIN>/horizon` for the emails listed in
`HORIZON_ALLOWED_EMAILS`.

### Database backups

```bash
bash scripts/backup-db.sh
```

Writes `backups/crawler-<timestamp>.sql.gz` and prunes files older than
`RETENTION_DAYS` (default 14). Schedule it with cron:

```cron
30 3 * * * cd /opt/crawler && bash scripts/backup-db.sh >> backups/backup.log 2>&1
```

Copy backups off the server (e.g. `rclone`, `scp`) — a backup on the same disk
does not protect against server loss. Restore with:

```bash
gunzip -c backups/crawler-<timestamp>.sql.gz | \
  docker compose exec -T postgres psql -U crawler -d crawler
```

### Rolling back

```bash
bash scripts/rollback.sh            # previous commit
bash scripts/rollback.sh v1.2.0     # a tag or commit
```

Migrations are not reverted automatically; review schema changes before rolling
back across a release that migrated data.

## 7. Updating the dashboard only

```bash
cd /opt/frontend && git pull
cd /opt/crawler && docker compose build frontend && docker compose up -d frontend
```

## 8. Security checklist

- `APP_DEBUG=false`, `APP_ENV=production`, `FORCE_HTTPS=true`
- Strong `DB_PASSWORD`, `REDIS_PASSWORD` and `APP_KEY`; `.env` is never committed
- UFW allows only 22/80/443; PostgreSQL and Redis publish no host ports
- Cookies are `Secure`, `HttpOnly`, `SameSite=Lax`; Sanctum stateful domains
  limited to the production hostname
- Nginx sends HSTS, `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy` and `Permissions-Policy`
- Edge rate limits (20 r/s API, 2 r/s auth) complement Laravel's per-user limits
- Horizon is gated by email; the dashboard has no public write endpoints
- Keep the OS patched (`unattended-upgrades` is enabled by the setup script)

## 9. Troubleshooting

| Symptom | Check |
| --- | --- |
| 502 from Nginx | `bash scripts/logs.sh app` — PHP-FPM crashed or is still starting |
| 500 on `/api/*` | `storage/logs/laravel.log`; usually a bad `.env` value or missing `APP_KEY` |
| Login loops back to `/login` | `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS` and `APP_URL` must match `DOMAIN` |
| Certificate errors | `docker compose logs certbot`; re-run `scripts/init-letsencrypt.sh` |
| Queues not processing | `docker compose ps horizon`; `docker compose exec horizon php artisan horizon:status` |
| Dashboard shows stale data | `docker compose build frontend && docker compose up -d frontend` |
