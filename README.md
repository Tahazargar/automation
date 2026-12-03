# Crawler Platform

Two independent repositories live side by side:

| Folder | Contents |
| --- | --- |
| `backend/` | Laravel 13 API, modules, Docker dev stack, deployment orchestration |
| `frontend/` | Next.js 16 dashboard (Persian, RTL) |

Phases 1–6 are complete: modular Laravel skeleton, Sanctum SPA auth, API
envelope/error conventions, a service-agnostic crawl engine (pluggable
HTTP/browser fetchers, retries, politeness, runs, queue/Horizon, scheduler,
run/log API), a Persian RTL dashboard with live stats, service cards, a
filterable/paginated run history and run detail view, plus Phase 5 results
browsing, asynchronous CSV/XLSX exports and Telegram/email notifications.
Includes the Docker dev stack and Pest/Larastan/Pint plus
ESLint/Prettier/TypeScript gates. Phase 4 ships a LinkedIn public-jobs crawl
service (guest search, no API key). Phase 6 adds the production stack
(PHP-FPM + Chromium image, multi-stage Next.js image, Nginx with TLS and rate
limits, Let's Encrypt, deploy/rollback/backup scripts) — see
`backend/docs/DEPLOYMENT.md`.

## Run everything

```bash
cd backend
cp .env.example .env
docker compose -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.dev.yml exec app php artisan key:generate
docker compose -f docker-compose.dev.yml exec app php artisan migrate
```

Then open http://localhost:3000, register an account and sign in.

See `backend/README.md` and `frontend/README.md` for details, conventions and the
roadmap (crawler engine, services, LinkedIn jobs, notifications, exports,
production deployment).
