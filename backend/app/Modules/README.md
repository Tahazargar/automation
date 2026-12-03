# Modules

Every feature lives in its own module under `app/Modules`. A module owns its
HTTP layer, actions, DTOs, contracts, migrations and tests.

| Module | Responsibility |
| --- | --- |
| `Auth` | Sanctum SPA authentication (register, login, logout, me). |
| `Crawler` | Generic crawling engine. Knows nothing about concrete services. |
| `Services` | Registry and management of crawl services. |
| `LinkedInJobs` | LinkedIn public jobs crawl service (guest search, no API key). |
| `Notifications` | Telegram and email channels (Phase 5). |
| `Exports` | CSV/Excel exports (Phase 5). |

## Conventions

- Register a module by extending `App\Support\Modules\ModuleServiceProvider`
  and adding the provider to `bootstrap/providers.php`.
- Put API routes in `app/Modules/<Name>/routes/api.php`; they are mounted under
  `/api/v1` automatically.
- Put migrations in `app/Modules/<Name>/database/migrations`; they are loaded
  automatically.
- Cross-module dependencies go through contracts/interfaces only. The
  `Crawler` module must never import a concrete service class.
