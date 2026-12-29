# API Contract

Base path: `/api/v1/*`. All responses are JSON.

## Success envelope
```json
{
  "success": true,
  "message": "Booking created.",
  "data": {},
  "meta": {}
}
```
- `success`: always `true`.
- `message`: human-readable summary.
- `data`: the payload (object or array).
- `meta`: pagination / extra metadata (`meta` may be `null`).

## Error envelope
```json
{
  "success": false,
  "message": "Validation failed.",
  "errors": {}
}
```
- `success`: always `false`.
- `message`: human-readable summary.
- `errors`: field errors or a general error detail.

## Auth header
- Sanctum Bearer token only.
- Every protected request must send:
  ```
  Authorization: Bearer <token>
  Accept: application/json
  ```

## Roles
- `traveler`, `operator`, `admin`.

## Conventions
- Timezone: `Asia/Dhaka`.
- Idempotent payments keyed on `(gateway, trx_id)`.
- Booking states: `pending_payment` -> `confirmed` -> `cancelled` -> `refunded` (15-minute hold on `pending_payment`).
- Concurrency: DB transaction + `lockForUpdate()` on `package_departures`.
