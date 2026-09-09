# API v1 Mobile Foundation

Base URL: `/api/v1`

All endpoints return:

```json
{
  "status": true,
  "message": "Success",
  "data": {},
  "meta": {}
}
```

Errors return:

```json
{
  "status": false,
  "message": "Error message",
  "code": "ERROR_CODE",
  "errors": {}
}
```

## Public Endpoints

- `POST /auth/register`
- `POST /auth/login`
- `POST /auth/forgot-password`
- `GET /home`
- `GET /app-config`
- `GET /contests`
- `GET /contests/free`
- `GET /contests/paid`
- `GET /contests/deadline-soon`
- `GET /contests/{slug}`
- `GET /categories/{slug}/contests`
- `GET /countries/{slug}/contests`
- `GET /blog`
- `GET /blog/{slug}`
- `GET /pages`
- `GET /pages/{slug}`
- `GET /packages`
- `GET /packages/{slug}`
- `POST /contact-support`
- `POST /reports`

## Authenticated Endpoints

Use `Authorization: Bearer <token>`.

- `GET /auth/me`
- `POST /auth/logout`
- `POST /auth/logout-all`
- `POST /auth/resend-verification`
- `PATCH /auth/profile`
- `PUT /auth/password`
- `DELETE /auth/account`
- `GET /user/profile`
- `GET /user/viewed-contests`
- `GET /favorites`
- `POST /favorites/{contestSlug}`
- `DELETE /favorites/{contestSlug}`
- `POST /devices`
- `DELETE /devices`
- `POST /packages/{packageSlug}/subscribe`
- `GET /subscriptions/active`
- `GET /subscriptions/history`
- `GET /link-view-status`
- `POST /contests/{contestSlug}/unlock-link`

## Subscription Required Response

```json
{
  "status": false,
  "code": "SUBSCRIPTION_REQUIRED",
  "message": "Daily free view limit reached. Please subscribe to continue.",
  "data": {
    "daily_limit": 2,
    "used_today": 2,
    "remaining": 0,
    "unlimited": false
  }
}
```

## Mobile Device Token Payload

```json
{
  "device_id": "optional-device-id",
  "platform": "android",
  "fcm_token": "fcm-token",
  "app_version": "1.0.0"
}
```

## Pagination

List endpoints support both styles. Existing clients need no changes.

**Offset (default).** `?page=` and `?per_page=`; `per_page` is capped at 50 and
`page` at 1000 — beyond that the API returns 400 and asks for a cursor.

```json
"meta": { "current_page": 1, "last_page": 12, "per_page": 15, "total": 174, "has_more": true }
```

**Cursor.** Send `?cursor=<token>` (or `?use_cursor=1` for the first page).
There is no `total`: computing it is the `COUNT(*)` that cursor pagination
exists to avoid.

```json
"meta": { "per_page": 15, "next_cursor": "eyJpZCI6MTIzfQ", "prev_cursor": null, "has_more": true }
```

Use cursor pagination for infinite scroll and anything mobile.

## Error codes

Branch on `code`, never on `message` — messages are localised and get reworded,
codes do not. Defined in `App\Support\ErrorCode`.

| Code | HTTP | Meaning |
|---|---|---|
| `VALIDATION_ERROR` | 422 | Field errors are in `errors` |
| `UNAUTHENTICATED` | 401 | Missing, expired or revoked token |
| `TOKEN_EXPIRED` | 401 | Token passed its expiry |
| `FORBIDDEN` | 403 | Authenticated but not allowed |
| `EMAIL_NOT_VERIFIED` | 403 | Verification required first |
| `NOT_FOUND` | 404 | No such resource, or not published |
| `SUBSCRIPTION_REQUIRED` | 402 | Daily free limit reached |
| `DAILY_LIMIT_REACHED` | 402 | Package limit reached |
| `GUEST_ACCESS_DISABLED` | 402 | Guest link viewing is off |
| `RATE_LIMITED` | 429 | See `Retry-After` |
| `DUPLICATE_TRANSACTION` | 409 | Payment reference already processed |
| `ALREADY_EXISTS` | 409 | Resource already exists |
| `SERVER_ERROR` | 500 | Unhandled failure |

## Rate limits

| Caller | Limit |
|---|---|
| Guest | 60/min per IP |
| Authenticated | 180/min per user |
| Staff | 300/min per user |
| `auth/register`, `auth/login`, `auth/forgot-password` | 5/min per IP **and** per email |
| `contests/{slug}/unlock-link` | 20/min |

`X-RateLimit-Limit`, `X-RateLimit-Remaining` and `Retry-After` are exposed to
browsers via CORS.

## Tokens

`register` and `login` return:

```json
{ "token_type": "Bearer", "access_token": "...", "expires_at": "2026-10-09T12:00:00+00:00", "user": {} }
```

Tokens carry the `user` ability only and expire after 30 days
(`SANCTUM_EXPIRATION`). Browser clients should keep the token in an httpOnly
cookie set by their own server, never in JavaScript-readable storage.

## Machine-readable spec

```bash
npm run api:sync
```

Writes `storage/api-docs/openapi.json` (OpenAPI 3.1) and
`resources/types/api.d.ts` (TypeScript types for the client).
