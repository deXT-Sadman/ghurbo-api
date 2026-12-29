# ghurbo-api

Laravel 11/12 REST API + Admin backend for Ghurbo.

## Requirements
- PHP 8.2+
- Composer
- A database (MySQL / PostgreSQL)
- Node.js (for the Admin front-end assets)

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Environment
Key variables (see `.env.example`):

| Variable | Description |
| --- | --- |
| `APP_ENV` | `local` / `production` |
| `APP_TIMEZONE` | `Asia/Dhaka` |
| `APP_URL` | Base API URL |
| `DB_*` | Database connection |
| `SANCTUM_STATEFUL_DOMAINS` | Domains allowed for Sanctum |
| `DEMO_MODE` | `true` enables showcase mode (Demo Traveler / Demo Admin) |

## API docs
- Contract and conventions: [docs/api-contract.md](docs/api-contract.md)
- All endpoints are prefixed with `/api/v1/*`.
- TODO: link the generated OpenAPI / Scribe docs here.

## Docker
- `docker/Dockerfile` and `docker/entrypoint.sh` are placeholders for Render / Railway deployment.
