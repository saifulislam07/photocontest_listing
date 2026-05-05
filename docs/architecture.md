# Photography Contest Platform Architecture

## Stack

- Laravel 12, PHP 8.3, MySQL
- Blade frontend with Vite, Tailwind-compatible CSS, Alpine, and Vue entry support
- AdminLTE admin dashboard
- Spatie Laravel Permission for roles and permissions
- Database queues and Laravel Scheduler for scraping

## Core Domains

- Contests: published, pending, archived, rejected photography opportunities.
- Taxonomy: categories, countries, tags.
- Scraping: source definitions, queued source jobs, scraped logs, duplicate hashes.
- Subscription access: packages, user subscriptions, payments, daily link view logs.
- CMS and marketing: pages, menus, SEO settings, tracking settings, blog posts, ads.

## Database Design

The primary schema lives in `database/migrations/2026_05_05_100000_create_photography_platform_tables.php`.

Important tables:

- `contests`: contest content, SEO fields, URLs, status, `source_hash`.
- `contest_sources`: active scrape source URLs and parser metadata.
- `scraped_logs`: created, updated, duplicate, and failed scrape records.
- `subscription_packages`, `user_subscriptions`, `payments`: monetization layer.
- `link_view_logs`: daily access-control audit trail.
- `site_settings`, `seo_settings`, `tracking_settings`: configurable frontend behavior.

## Duplicate Prevention

Scraped contests are keyed by:

```php
hash('sha256', strtolower(trim($title.'|'.$organizer.'|'.$deadline.'|'.$sourceUrl)));
```

`App\Services\ContestIngestionService` uses `Contest::updateOrCreate(['source_hash' => $hash], [...])`, so new scraped contests are inserted as `pending` and existing records are updated instead of duplicated.

## Subscription Access

`App\Services\SubscriptionAccessService` checks:

- active unlimited subscription first
- guest access setting
- active package daily limit
- fallback `daily_free_link_view_limit` setting, defaulting to 2

The route `contests/{contest}/submission-link` uses `contest.link.access` middleware and records each allowed view in `link_view_logs`.

## Scraping Flow

1. Scheduler runs `contests:scrape` daily at 02:00.
2. The command dispatches `ScrapeContestSourceJob` for active sources.
3. The job fetches the source with safe headers and a timeout.
4. Parsed data goes through `ContestIngestionService`.
5. Admin reviews pending contests before publishing.

## Routes

- Public: home, listing, detail, category, country, free, paid, deadline soon, blog, pages, pricing.
- Authenticated user: dashboard, profile, subscription start.
- Admin: dashboard, contests, packages, scraping sources, settings.
- API: versioned `/api/v1` mobile endpoints using Sanctum bearer tokens.

## API Foundation

The first mobile-ready API layer is implemented in `routes/api.php`.

- Auth uses Laravel Sanctum personal access tokens.
- JSON responses use `App\Support\ApiResponse`.
- API request logging is handled by `api.log` middleware into `api_logs`.
- Device tokens are stored in `user_devices` for future FCM push notifications.
- Favorites, viewed contests, reports, packages, subscriptions, pages, blog, app config, and contest link unlock flows are available under `/api/v1`.
- API error formatting is normalized in `bootstrap/app.php` for validation, auth, 404, and rate-limit responses.

See `docs/api-v1.md` for endpoint details.

## Roadmap

1. Connect `.env` to MySQL and run migrations/seeders.
2. Replace the generic scraper parser with source-specific parser classes.
3. Add full CRUD screens for categories, countries, tags, pages, menus, blog, ads, users, roles, payments.
4. Add image upload handling and responsive image variants.
5. Add sitemap, robots.txt, JSON-LD event schema, Open Graph, and Twitter card rendering.
6. Add payment gateway implementations for bKash, Nagad, Stripe, and PayPal.
7. Add feature tests for subscription limits, duplicate scraping, and admin publishing.
8. Run responsive browser checks at 320, 375, 414, 768, 1024, 1366, 1440, and 1920 widths.
