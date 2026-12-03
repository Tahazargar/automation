# Crawler Platform — Backend (Laravel API)

API-only Laravel application that powers a modular crawling platform. The
crawling engine is reusable and knows nothing about concrete services; the first
concrete service (LinkedIn public jobs) ships in Phase 4.

**Status: Phases 1–6 complete.**

## Stack

- Laravel 13, PHP 8.4, PostgreSQL, Redis, Horizon
- Sanctum SPA cookie authentication (single user role)
- spatie/laravel-data DTOs, Pest, Larastan (level 8), Pint

## Quick start (Docker)

```bash
cp .env.example .env
docker compose -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.dev.yml exec app php artisan key:generate
docker compose -f docker-compose.dev.yml exec app php artisan migrate
```

- API: http://localhost:8000/api/v1
- Dashboard: http://localhost:3000 (the `frontend` folder is mounted by compose)
- Mailpit: http://localhost:8025
- Horizon: http://localhost:8000/horizon (local only, protected in production)

`make up`, `make logs`, `make migrate`, `make test` wrap the common commands.

The compose file expects the dashboard repository at `../frontend`. Set
`SESSION_DOMAIN=localhost` so the session cookie is shared between
`localhost:8000` and `localhost:3000`.

`SESSION_COOKIE` is pinned to `crawler_session` so the dashboard's optimistic
route protection can rely on a stable cookie name. Keep
`SESSION_COOKIE_NAME` on the frontend in sync with it.

## Local run without Docker

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Point `DB_*` at a local PostgreSQL instance and `REDIS_*` at a local Redis, or
use SQLite for a quick smoke test:

```bash
# .env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Then `php artisan migrate` and `php artisan serve`.

## API conventions

All endpoints live under `/api/v1` and return one envelope.

Success:

```json
{
  "success": true,
  "message": "Logged in successfully.",
  "data": { "id": 1, "name": "Ada", "email": "ada@example.com" }
}
```

Paginated responses add `meta` (pagination) and `links`.

Error:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "code": "VALIDATION_ERROR",
  "errors": { "email": ["The email field is required."] }
}
```

Error codes: `VALIDATION_ERROR`, `UNAUTHENTICATED`, `FORBIDDEN`, `NOT_FOUND`,
`METHOD_NOT_ALLOWED`, `CONFLICT`, `TOO_MANY_REQUESTS`, `SERVER_ERROR`,
`BAD_REQUEST`.

Rate limits: 60 requests/minute per user/IP for the API, 5 requests/minute per
IP for login/register (`config/api.php`, env `API_RATE_LIMIT`,
`API_AUTH_RATE_LIMIT`).

### Auth endpoints

| Method | Path | Description |
| --- | --- | --- |
| POST | `/api/v1/auth/register` | Create account and start a session |
| POST | `/api/v1/auth/login` | Start a session |
| POST | `/api/v1/auth/logout` | End the session (auth required) |
| GET | `/api/v1/auth/me` | Current user (auth required) |
| GET | `/sanctum/csrf-cookie` | Issue the XSRF-TOKEN cookie |

The dashboard uses the Sanctum SPA flow: call `/sanctum/csrf-cookie`, then send
`X-XSRF-TOKEN` plus cookies on every mutating request.

## Architecture

```
app/
  Modules/
    Auth/            # Sanctum SPA auth
    Crawler/         # generic engine (Phase 2)
    Services/        # service registry (Phase 2/3)
    LinkedInJobs/    # first concrete service (Phase 4)
    Notifications/   # Telegram + email (Phase 5)
    Exports/         # CSV/Excel (Phase 5)
  Support/
    Api/             # ApiResponse, ApiErrorCode
    Exceptions/      # ApiException
    Modules/         # ModuleServiceProvider base class
```

Each module registers its own routes (`modules/<Name>/routes/api.php`, mounted
under `/api/v1`) and migrations. Cross-module calls must go through contracts,
never concrete classes.

Request flow: `Controller -> FormRequest -> Action -> Repository -> Model`, with
DTOs at every boundary and API Resources for output.

### Adding a module

1. Create `app/Modules/<Name>/Providers/<Name>ServiceProvider.php` extending
   `App\Support\Modules\ModuleServiceProvider`.
2. Add the provider to `bootstrap/providers.php`.
3. Add routes/migrations in the module folder; they are auto-loaded.
4. Depend on other modules only through interfaces.

## Quality gates

```bash
php artisan test          # Pest unit + feature tests
vendor/bin/pint --test    # code style
vendor/bin/phpstan analyse --memory-limit=1G
```

Tests use SQLite in memory and never call the network.

## Crawler engine (Phase 2)

The engine is service-agnostic: it fetches, retries, throttles, parses and
persists, but knows nothing about LinkedIn or any concrete site. Concrete
services are added later (Phase 4) by implementing one interface.

### Pieces

- `Contracts/CrawlServiceInterface` — a service defines `targets()`, `parse()`
  and `persist()`; the runner calls them.
- `Contracts/FetcherInterface` + `FetcherFactoryInterface` — pluggable drivers.
  `http` (Laravel HTTP client) and `browser` (Playwright via a Node script) ship
  by default. Drivers are configured in `config/crawler.php` under `drivers`.
- `RetryingFetcher` — exponential backoff decorator. Retries connection errors
  and the configured statuses (`429, 500, 502, 503, 504`), then throws
  `FetchFailedException`.
- `Politeness/DomainRateLimiter` — per-domain request budget
  (`requests_per_minute`) plus a random inter-request delay.
- `Services/CrawlRunner` — executes a run: throttle → fetch → parse → persist,
  tracks counters, aborts on the failure threshold, records logs, calls the
  service's `afterRun()` hook.
- `Repositories/CrawlItemRepository` — idempotent upsert keyed by
  `(service_key, unique_key)`; reports new vs updated counts.
- `Jobs/RunCrawlServiceJob` — runs a pending run on the `crawling` queue.
- `Models/CrawlRun`, `CrawlRunLog`, `CrawlItem` — run history, per-run logs and
  deduplicated items.

### Adding a crawl service

1. Implement `App\Modules\Crawler\Contracts\CrawlServiceInterface` in your
   module (e.g. `LinkedInJobs`). Keep parsing in the service, not the engine.
   `defaultSchedule()` seeds the cron expression the first time the service is
   synced (null = no automatic runs until configured).
2. Register it in the service registry during your module's boot:
   `app(CrawlServiceRegistry::class)->register($service);`
3. Run `php artisan crawl:sync-services` to create its `crawl_services` row
   (set `schedule` there for automatic runs).

### Endpoints

All require authentication (`auth:sanctum`).

| Method | Path | Description |
| --- | --- | --- |
| GET | `/api/v1/dashboard/stats` | Aggregated counters for the dashboard |
| GET | `/api/v1/services` | List known crawl services |
| GET | `/api/v1/services/{key}` | Show a service (schedule, driver, settings) |
| PUT | `/api/v1/services/{key}` | Update `enabled`, `schedule`, `driver`, `settings` (null removes a setting key) |
| POST | `/api/v1/services/{key}/runs` | Queue a manual run (`202`) |
| GET | `/api/v1/runs` | Paginated runs (`?service=&status=&per_page=`) |
| GET | `/api/v1/runs/{id}` | Single run |
| GET | `/api/v1/runs/{id}/logs` | Paginated run logs (newest first) |
| GET | `/api/v1/results` | Paginated crawl items (`?service=&q=&per_page=`) |
| GET | `/api/v1/results/{id}` | Single crawl item |
| POST | `/api/v1/exports` | Queue a CSV/XLSX export (`202`) |
| GET | `/api/v1/exports` | Paginated exports for the current user |
| GET | `/api/v1/exports/{id}` | Single export |
| GET | `/api/v1/exports/{id}/download` | Download a completed export |
| GET | `/api/v1/notification-settings` | Per-channel notification settings |
| PUT | `/api/v1/notification-settings` | Update notification settings |
| POST | `/api/v1/notification-settings/test` | Send a test notification |

Starting a run is guarded: only one active (`pending`/`running`) run per service
is allowed, otherwise the API returns `409 CONFLICT`.

### Queues and scheduler

- Crawling jobs use the `crawling` queue (`CRAWLER_QUEUE`). Horizon supervises
  `crawling`, `notifications`, `exports` and `default`.
- `routes/console.php` schedules `crawl:dispatch-scheduled` every minute; it
  dispatches runs for enabled services whose cron `schedule` is due, skipping
  services that already have an active run.
- Commands: `php artisan crawl:sync-services`,
  `php artisan crawl:dispatch-scheduled`.

### Environment

`CRAWLER_DEFAULT_DRIVER`, `CRAWLER_USER_AGENT`, `CRAWLER_TIMEOUT`,
`CRAWLER_CONNECT_TIMEOUT`, `CRAWLER_MAX_ATTEMPTS`,
`CRAWLER_RETRY_BASE_DELAY_MS`, `CRAWLER_RETRY_MULTIPLIER`,
`CRAWLER_RETRY_MAX_DELAY_MS`, `CRAWLER_REQUESTS_PER_MINUTE`,
`CRAWLER_MIN_DELAY_MS`, `CRAWLER_MAX_DELAY_MS`, `CRAWLER_FAILURE_CONSECUTIVE`,
`CRAWLER_FAILURE_ERROR_RATE`, `CRAWLER_FAILURE_MIN_REQUESTS`, `CRAWLER_QUEUE`,
`CRAWLER_BROWSER_NODE_BINARY`, `CRAWLER_BROWSER_SCRIPT`,
`CRAWLER_BROWSER_TIMEOUT`. See `.env.example`.

### Manual test

```bash
php artisan migrate
php artisan crawl:sync-services
# with a registered service:
curl -X POST http://localhost:8000/api/v1/services/<key>/runs -b cookies.txt
curl http://localhost:8000/api/v1/runs -b cookies.txt
php artisan queue:work --queue=crawling      # or run Horizon
php artisan schedule:work                    # optional: scheduled runs
```

## LinkedIn public jobs (Phase 4)

`LinkedInJobs` implements the crawler's `CrawlServiceInterface` against
LinkedIn's public (guest) job search — no login or API key required. It is
registered automatically and created by `php artisan crawl:sync-services`.

- Targets: `https://www.linkedin.com/jobs-guest/jobs/api/seeMoreJobPostings/search`
  built from `keywords` × `pages` (25 results per page), optionally scoped by
  `location`, `geo_id`, `distance`, `posted_within` (`f_TPR`), `workplace`
  (`f_WT`: remote/hybrid/onsite) and `easy_apply_only` (`f_AL=true`). An
  explicit `urls` list in the service settings bypasses search.
- Parsing: reads `base-search-card` job cards (title, company, location, posted
  date, salary, employment type, canonical job URL) and keys items by the
  LinkedIn job id, so re-runs update instead of duplicating.
- Job details: after the search pass, the service fetches each job's detail
  fragment from the guest job-posting API (`/jobs-guest/jobs/api/jobPosting/{id}`),
  reusing the search session cookies and CSRF token. It stores the description
  text, seniority level, job function, industries, applicant count, salary,
  `remote` and `easy_apply` flags. Details are capped by `max_details`
  (default 10), refreshed every `detail_refresh_days` (default 14), spaced by
  `detail_delay_ms` (default 5000), and stop immediately on HTTP 429/999.
  Set `detail_driver` to `browser` if LinkedIn challenges the HTTP client.
- All selectors live in `Parsing/LinkedInJobsParser.php`; when LinkedIn changes
  its markup, that is the only file to update.
- Settings live in `crawl_services.settings` (JSON), e.g.
  `{"keywords":["php developer"],"location":"Tehran","pages":1,"workplace":"remote","easy_apply_only":true,"max_details":20}`.
  Defaults come from `config/linkedin.php` (`LINKEDIN_*` env).
- The default schedule is every 12 hours (`0 */12 * * *`) to keep public
  LinkedIn traffic low; `crawl:sync-services` only seeds it for new rows.
- The HTTP and browser fetchers honour an explicit `User-Agent` header, which
  the LinkedIn service sets to a browser UA to reduce bot blocking.

### Manual test

```bash
php artisan crawl:sync-services
# optional: tune settings/schedule on the row, e.g.
#   UPDATE crawl_services SET settings='{"keywords":["php developer"],"location":"Tehran"}',
#     schedule='0 */6 * * *' WHERE key='linkedin-jobs';
php artisan crawl:dispatch-scheduled   # or POST /api/v1/services/linkedin-jobs/runs
php artisan queue:work --queue=crawling
```

> LinkedIn's public markup changes periodically and may rate-limit or block
> automated traffic. Keep request rates low (`CRAWLER_REQUESTS_PER_MINUTE`,
> politeness delays) and review LinkedIn's terms before enabling schedules.

## Results, exports & notifications (Phase 5)

### Results browsing

`GET /api/v1/results` exposes deduplicated `crawl_items` with `service` and `q`
filters (`q` matches `unique_key` or `source_url`) plus pagination.
`GET /api/v1/results/{id}` returns a single item.

### Exports

Exports are asynchronous so large result sets never block a request:

1. `POST /api/v1/exports` with `{ "format": "csv"|"xlsx", "service"?, "q"? }`
   creates an `exports` row (`pending`) and returns `202`.
2. `GenerateExportJob` runs on the `exports` queue: it streams matching items to
   `storage/app/private/exports/<uuid>.<ext>` via `ResultExporter`
   (`chunkById(500)`; CSV via `fputcsv`, XLSX via OpenSpout) and marks the row
   `completed` with `rows_count` and `file_name`.
3. `GET /api/v1/exports/{id}/download` streams the file (only when `completed`;
   `409` otherwise). Exports are scoped to the user who created them.

Files are written with `0755`/`0644` permissions so the web process can read
them even when the queue worker runs as a different user.

### Notifications

- `user_notification_settings` stores one row per `(user, channel)` for the
  `telegram` and `email` channels.
- The crawler emits `CrawlRunFinished` (the engine stays service-agnostic); a
  listener in the Notifications module dispatches `SendCrawlRunNotificationJob`
  on the `notifications` queue when a run finished with `items_new > 0`.
- `CrawlRunNotifier` delivers to every user with an enabled channel: Telegram via
  the Bot API (`TelegramClient`) and email via `NotificationMail`.
- `POST /api/v1/notification-settings/test` sends a test message to the current
  user's enabled channels (`409` when none are enabled).

### Environment

`TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` (fallback chat id when a user has not
set one), `NOTIFICATIONS_QUEUE`, `EXPORTS_QUEUE`, plus the usual `MAIL_*`
settings. Locally `MAIL_MAILER=log`; in Docker point it at Mailpit
(`http://localhost:8025`).

### Manual test

```bash
php artisan migrate
# with an authenticated SPA session (cookies.txt):
curl 'http://localhost:8000/api/v1/results?per_page=10' -b cookies.txt
curl -X POST http://localhost:8000/api/v1/exports \
  -H 'Content-Type: application/json' -d '{"format":"csv"}' -b cookies.txt
php artisan queue:work --queue=exports       # or run Horizon
curl -L http://localhost:8000/api/v1/exports/1/download -b cookies.txt -o results.csv
```

## Roadmap

- Phase 2 (done): fetcher drivers, proxy abstraction, politeness, runs,
  queue/Horizon, scheduler, manual run endpoint.
- Phase 3 (done): services and runs dashboard (frontend), plus the
  `/dashboard/stats` aggregate endpoint.
- Phase 4 (done): LinkedIn public jobs service (guest search, no API key).
- Phase 5 (done): results browsing, CSV/XLSX exports, Telegram/email
  notifications.
- Phase 6 (done): production Docker/Nginx/SSL, deploy scripts, hardening.

## Production deployment (Phase 6)

The full runbook lives in `docs/DEPLOYMENT.md`. In short:

| File | Purpose |
| --- | --- |
| `Dockerfile` | Production PHP-FPM image (extensions, OPcache, Node + Chromium for the browser driver) |
| `docker/prod/php/` | `php.ini`, PHP-FPM pool and container entrypoint (config/route/view caching) |
| `docker/prod/nginx/` | TLS termination, HTTP→HTTPS redirect, gzip, security headers, rate limits, API/Next.js routing |
| `docker-compose.yml` | app, Horizon, scheduler, Nginx, frontend, PostgreSQL, Redis, certbot |
| `scripts/` | `setup-server.sh`, `init-letsencrypt.sh`, `deploy.sh`, `rollback.sh`, `backup-db.sh`, `logs.sh` |
| `Makefile` | `make prod-up`, `prod-deploy`, `prod-ssl`, `prod-backup`, … |

Both applications are served from one domain: Nginx routes `/api`, `/sanctum`,
`/horizon` and `/up` to PHP-FPM and everything else to the Next.js container, so
the Sanctum SPA cookie flow stays same-site. The dashboard image is built from
`../frontend` (`FRONTEND_BUILD_CONTEXT`) or pulled as `FRONTEND_IMAGE`.

Hardening applied in this phase:

- `TRUSTED_PROXIES` (default `*`) so client IPs and the https scheme survive the
  reverse proxy; `FORCE_HTTPS` forces https URLs.
- Horizon's `viewHorizon` gate now allows `HORIZON_ALLOWED_EMAILS` outside local.
- Route caching is enabled, which required replacing the two closure routes
  (`/api/v1` and `/`) with a controller action and a redirect.
- Production PHP runs with OPcache (timestamps off), `display_errors=off`, and
  logs to stderr; Nginx adds HSTS and the usual security headers.

```bash
# on the server, after filling in .env
bash scripts/init-letsencrypt.sh
bash scripts/deploy.sh
```
