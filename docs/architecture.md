# Photography Contest Platform Architecture

> Scope: this describes the system **as it is today**. The migration to an
> API-first React stack and the scale work behind it are planned in
> [`plan.md`](../plan.md); items already delivered are marked below.

## Stack

- Laravel 12, PHP 8.2+, MySQL
- Blade frontend with Vite, Tailwind-compatible CSS, Alpine, and Vue entry support
- AdminLTE admin dashboard
- Spatie Laravel Permission for roles and permissions
- **Redis** for cache, queue, and session; Laravel Scheduler for maintenance jobs
- Sanctum personal access tokens for the API
- Scramble for the OpenAPI spec, `openapi-typescript` for generated client types

## Core Domains

- Contests: published, pending, archived, rejected photography opportunities.
- Taxonomy: categories, countries, tags.
- Contest sites: a directory of external contest sites (`contest_sites`).
- Subscription access: packages, user subscriptions, payments, daily link view logs.
- CMS and marketing: pages, menus, SEO settings, tracking settings, blog posts, ads,
  newsletter subscribers, email campaigns.

> **No scraping subsystem exists.** Contest ingestion, source definitions, scraped
> logs and the `source_hash` duplicate key were removed by
> `2026_05_23_000001_remove_contest_import_artifacts`. Reintroducing an ingestion
> pipeline is Phase 4 in `plan.md`.

## Database Design

The primary schema lives in
`database/migrations/2026_05_05_100000_create_photography_platform_tables.php`,
extended by `2026_05_05_110000_create_api_mobile_support_tables.php`,
`2026_05_23_000002_create_contest_sites_table.php` and
`2026_05_23_000003_create_email_marketing_tables.php`.

Important tables:

- `contests`: contest content, SEO fields, URLs, status, soft deletes.
- `contest_sites`: directory of external contest websites.
- `subscription_packages`, `user_subscriptions`, `payments`: monetization layer.
- `link_view_logs`: daily access-control audit trail.
- `contest_view_logs`, `api_logs`: high-volume telemetry (see below).
- `user_devices`: FCM tokens for future push notifications.
- `site_settings`, `seo_settings`, `tracking_settings`: configurable frontend behavior.

### Indexes

`2026_09_09_000001_add_scale_indexes` adds composite indexes matching the real
query patterns rather than single-column ones — `(status, published_at)`,
`(status, category_id, published_at)`, `(user_id, viewed_on)`,
`(user_id, status, ends_at)` and so on. On a large table these must be applied
with `pt-online-schema-change` or `gh-ost`; a plain `ALTER TABLE` locks it.

`2026_09_09_000003_add_contest_fulltext_index` adds a FULLTEXT index over
`(title, organizer, prize)`. Search previously ran `LIKE '%term%'`, which no
index can serve.

## Search

`App\Support\ContestSearch` is the only place that decides how a search runs:
FULLTEXT `MATCH ... AGAINST` in boolean mode on MySQL, a `LIKE` fallback on
other drivers (sqlite in tests). Moving to Meilisearch changes this one class.

## Subscription Access

`App\Services\SubscriptionAccessService` checks, in order:

1. active unlimited subscription
2. a contest the user already unlocked today — re-opening it costs no quota
3. guest access setting (for anonymous visitors)
4. active package daily limit
5. fallback `daily_free_link_view_limit` setting, defaulting to 2

The daily counter lives in the cache store (Redis in production) and only falls
back to a `COUNT` once per user per day; `recordView()` keeps it in step. Site
settings are read through `SiteSetting::cachedValue()`, and the model's `saved`
hook drops the cached value so admin edits take effect immediately.

The route `contests/{contest}/submission-link` uses the `contest.link.access`
middleware and records each allowed view in `link_view_logs`.

## Payments

`App\Services\PaymentRecorder` is the single place a payment becomes real.
`payments` carries a unique key on `(gateway, transaction_id)`, so a webhook
delivered twice cannot create two rows or credit a subscription twice; the
service turns the resulting constraint violation into "already processed".
No gateway integration exists yet — that is Phase 4.

## Telemetry and the write path

Contest views and API requests are the two highest-volume writes, so neither
happens inline any more (`config/telemetry.php`):

- `LogApiRequest` samples successful requests (1% by default) and always keeps
  errors and slow requests. It is prepended to the `api` middleware group in
  `bootstrap/app.php`, not attached per route, so it also sees failures thrown
  by `SubstituteBindings`.
- Kept rows go to `App\Support\TelemetryBuffer`, which pushes onto a Redis list
  (`redis`), queues one job per row (`queue`), or writes through (`sync`, used
  in tests).
- `telemetry:flush` runs every minute, draining each list with LRANGE + LTRIM
  into a single bulk insert.
- `telemetry:prune` runs nightly and enforces retention in bounded chunks:
  `api_logs` 7 days, `contest_view_logs` 90, `link_view_logs` 180.

## Routes

- Public: home, listing, detail, category, country, free, paid, deadline soon, blog, pages, pricing.
- Authenticated user: dashboard, profile, subscription start.
- Admin: dashboard, contests, contest sites, packages, members, email marketing, settings.
- API: versioned `/api/v1` endpoints using Sanctum bearer tokens.

## API Foundation

Implemented in `routes/api.php` (39 endpoints).

- Auth uses Laravel Sanctum personal access tokens, minted with the `user`
  ability and a 30-day expiry (`SANCTUM_EXPIRATION`).
- JSON responses use `App\Support\ApiResponse`. `paginated()` emits either the
  offset envelope (`current_page`/`total`) or the cursor envelope
  (`next_cursor`, no `total`) — clients opt in with `?cursor=` or `?use_cursor=1`,
  so existing mobile clients are unaffected.
- Errors carry a stable `code` from `App\Support\ErrorCode`. Clients branch on
  `code`, never on the message text.
- Rate limits are tiered (`AppServiceProvider`): guest 60/min, authenticated
  180/min, staff 300/min, credential endpoints 5/min per IP *and* per identity,
  link unlock 20/min.
- CORS is configured in `config/cors.php` from `CORS_ALLOWED_ORIGINS`, with
  credentials enabled for the cookie-based SPA flow.
- Device tokens are stored in `user_devices` for future FCM push notifications.

### Generated contract

```bash
npm run api:sync     # export OpenAPI spec, then generate TypeScript types
```

- `storage/api-docs/openapi.json` — OpenAPI 3.1 spec (Scramble)
- `resources/types/api.d.ts` — generated client types (`openapi-typescript`)

See `docs/api-v1.md` for endpoint details.

## Testing

`php artisan test` runs against an in-memory sqlite database (`phpunit.xml`), so
it never touches development data. Telemetry is written through synchronously
and the API log is fully sampled during tests.

- `tests/Feature/Api/V1` — every `/api/v1` endpoint
- `tests/Feature/Telemetry` — sampling, buffering, retention
- `tests/Feature/Payments` — webhook idempotency

## Roadmap

Tracked in [`plan.md`](../plan.md). Phase 0 (foundation and quick wins) is done:
Redis, indexes, payment idempotency, CORS/Sanctum, the error-code contract,
cursor pagination, the OpenAPI/TypeScript pipeline, and the API test suite.

Next up (Phase 1): the Next.js public site against this API.
