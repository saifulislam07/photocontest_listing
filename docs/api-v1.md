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
