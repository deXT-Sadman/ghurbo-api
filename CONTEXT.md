# Ghurbo — Project Context & Rules

## Architecture
- Poly-repo: `ghurbo-api` (Laravel 11/12 REST API + Admin) and `ghurbo-web` (Next.js App Router + TypeScript + Tailwind CSS).
- API-first: every endpoint lives under `/api/v1/*`.
- Clients: the Next.js web app and a future Flutter app consume the same API.

## API response envelope
- Success:
  `{ success, message, data, meta }`
- Error:
  `{ success, message, errors }`

## Authentication
- Sanctum Bearer token auth only (Web + future Flutter app).
- Clients send `Authorization: Bearer <token>`.

## Roles
- `traveler`, `operator`, `admin`.

## Concurrency
- Use a DB transaction + `lockForUpdate()` on `package_departures` to prevent overselling / race conditions.

## Booking lifecycle
- States: `pending_payment` -> `confirmed` -> `cancelled` -> `refunded`.
- A `pending_payment` booking holds its seat for 15 minutes.

## Payments
- Idempotent payments keyed on `(gateway, trx_id)`.

## Timezone
- `Asia/Dhaka` is the source of truth for all business time.

## Showcase / demo
- Showcase support via `DEMO_MODE=true`.
- One-click Demo Traveler / Demo Admin login.
