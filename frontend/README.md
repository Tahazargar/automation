# Crawler Platform — Dashboard (Next.js)

Persian, fully RTL admin dashboard for the crawler platform. Built with Next.js
App Router, TypeScript, Tailwind CSS v4 and shadcn-style components.

**Status: Phases 1–6 complete.**

## Quick start

```bash
npm install
cp .env.example .env.local
npm run dev
```

Open http://localhost:3000. The Laravel API must be running on
http://localhost:8000 (see the backend README).

### Environment

| Variable              | Purpose                                                     |
| --------------------- | ----------------------------------------------------------- |
| `NEXT_PUBLIC_API_URL` | API URL used by the browser                                 |
| `API_INTERNAL_URL`    | API URL used by the Next.js server (Docker: `http://nginx`) |
| `APP_ORIGIN`          | Public dashboard origin sent on server-side API calls       |
| `SESSION_COOKIE_NAME` | Laravel session cookie used for the optimistic auth check   |

## Structure

```
app/
  (auth)/            # login + register, split brand layout
  (dashboard)/       # protected shell: dashboard, services, runs, results,
                     # settings, profile
  layout.tsx         # <html lang="fa" dir="rtl">
proxy.ts             # optimistic route protection (Next 16 proxy)
components/
  ui/                # button, input, card, badge, alert, skeleton, ...
  layout/            # sidebar, topbar shell, page header
  auth/              # login/register forms
  dashboard/         # stat cards, phase placeholders
  runs/              # runs table, filters, pagination, status badges, auto-refresh
  services/          # service cards + "run now" action
  results/           # results table, filters, CSV/XLSX export buttons
  exports/           # exports table + status badges
  settings/          # notification settings form (Telegram/email)
lib/
  api/               # typed fetch client (Sanctum SPA + CSRF)
  api/server.ts      # server-side GET helper (forwards session cookie)
  i18n/              # Persian dictionary + typed t()
  auth.ts            # server-side session lookup
  format.ts          # Persian date/number/duration/percent formatting
  runs.ts            # run status/trigger label maps
  exports.ts         # export status label map
```

## Pages (Phase 3)

- `/dashboard` — live stats (active services, runs today, new results, success
  rate) and the five most recent runs.
- `/services` — one card per synced crawl service: driver, schedule, enabled
  state, last sync, a manual "run now" action and a link to its runs.
- `/runs` — paginated run history with status/service filters.
- `/runs/[id]` — run summary (targets, items, errors, duration, timestamps),
  error message, and paginated logs. Active runs auto-refresh every 5 seconds.

## Pages (Phase 5)

- `/results` — paginated crawl items with service and free-text filters, plus
  CSV/Excel export buttons that queue an export and jump to `/exports`.
- `/exports` — the current user's exports with status badges, row counts and
  download links. Pending exports auto-refresh every 5 seconds.
- `/settings` — enable Telegram (optional chat id) and/or email notifications,
  save them, and send a test message.

## Data fetching

- Read-only pages are server components. `lib/api/server.ts` calls the API with
  the incoming session cookie plus `Origin`/`Referer` so Sanctum applies the
  stateful guard; a `401` redirects to `/login`.
- Mutations that need CSRF (e.g. starting a run) run in client components via
  `lib/api/client.ts`, then call `router.refresh()` to re-render the server data.

## Auth flow

- `proxy.ts` redirects unauthenticated requests (no session cookie) to `/login`.
- `app/(dashboard)/layout.tsx` calls `requireUser()`, which forwards cookies to
  `GET /api/v1/auth/me`. A stale cookie therefore cannot open the dashboard.
- The API client fetches `/sanctum/csrf-cookie` before mutating requests and
  sends `X-XSRF-TOKEN` with `credentials: "include"`.

## Internationalisation

All copy lives in `lib/i18n/fa.ts`. Use `t("nav.dashboard")` — keys are typed, so
typos fail the build. Adding a language means adding a dictionary and extending
`dictionary` in `lib/i18n/index.ts`.

## Scripts

```bash
npm run dev         # dev server
npm run build       # production build (standalone output)
npm run lint        # ESLint
npm run typecheck   # tsc --noEmit
npm run format      # Prettier + Tailwind class sorting
```

`make check` runs lint, typecheck and the format check.

## Docker (production)

`Dockerfile` builds the dashboard as a multi-stage standalone image
(`node:22-alpine`, `npm ci`, `next build`, non-root `nextjs` user, `node
server.js`). It is normally built by the backend's `docker-compose.yml`:

```bash
# from the backend repository
docker compose build frontend
docker compose up -d frontend
```

`NEXT_PUBLIC_API_URL` is inlined at build time and passed as a build arg from
the backend's `APP_URL`; `API_INTERNAL_URL`, `APP_ORIGIN` and
`SESSION_COOKIE_NAME` are read at runtime. See `backend/docs/DEPLOYMENT.md`.

## Notes

- Next.js 16 renamed middleware to `proxy.ts`.
- `output: "standalone"` is enabled for the production image (Phase 6).
- Results, exports and notification settings are live (Phase 5).
