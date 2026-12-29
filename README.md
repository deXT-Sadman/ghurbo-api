# ghurbo-api

Laravel 12 REST API + Admin backend for Ghurbo.

## Requirements
- PHP 8.2+
- Composer
- A database (SQLite by default; MySQL / PostgreSQL supported)
- Node.js (for the Admin front-end assets)

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The API is served at `http://localhost:8000/api/v1`.

## Environment
Key variables (see `.env.example`):

| Variable | Description |
| --- | --- |
| `APP_ENV` | `local` / `production` |
| `APP_TIMEZONE` | `Asia/Dhaka` |
| `APP_URL` | Base API URL (`http://localhost:8000`) |
| `DB_*` | Database connection (defaults to SQLite) |
| `SANCTUM_STATEFUL_DOMAINS` | Domains allowed for Sanctum |
| `FRONTEND_URL` | Primary web origin (CORS), default `http://localhost:3000` |
| `VERCEL_URL` | Vercel deployment host (CORS), optional |
| `DEMO_MODE` | `true` enables showcase mode (Demo Traveler / Demo Admin) |

## Demo accounts (seeded)
| Role | Email | Password |
| --- | --- | --- |
| traveler | `traveler@ghurbo.demo` | `password` |
| admin | `admin@ghurbo.demo` | `password` |

## API docs
- Contract and conventions: [docs/api-contract.md](docs/api-contract.md)
- All endpoints are prefixed with `/api/v1/*`.
- TODO: link the generated OpenAPI / Scribe docs here.

### Auth endpoints (`/api/v1`)
| Method | Path | Auth |
| --- | --- | --- |
| POST | `/auth/register` | public |
| POST | `/auth/login` | public |
| GET | `/auth/me` | Bearer token |
| POST | `/auth/logout` | Bearer token |

## Docker
- `docker/Dockerfile` and `docker/entrypoint.sh` are placeholders for Render / Railway deployment.
