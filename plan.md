# Photo Contest Platform — API-First React Migration & Hyper-Scale Plan

> **স্ট্যাটাস:** Draft v1 · **তারিখ:** 2026-09-08 · **স্কোপ:** পুরা প্রজেক্ট Blade → API-based React
> **টার্গেট লোড (assumption, Phase 4 শেষে):** 5M registered user, 1M MAU, 500K+ contest row,
> 50M+ view-log row/month, peak 2,000 req/s, p95 API latency < 200ms.
>
> এই নাম্বারগুলো ধরে নিয়েই নিচের সব ডিজাইন ডিসিশন নেওয়া হয়েছে। নাম্বার বদলালে Phase 3/4 এর
> অংশ ছোট করা যাবে, কিন্তু Phase 0–2 যেকোনো স্কেলেই লাগবে।

---

## 0. TL;DR — মূল সিদ্ধান্তগুলো

| বিষয় | সিদ্ধান্ত | কারণ |
|---|---|---|
| Backend | Laravel 12 **API-only** (`/api/v1`), Blade শুধু ট্রানজিশন পিরিয়ডে | API লেয়ার ইতিমধ্যেই ৪২টি endpoint নিয়ে দাঁড়ানো আছে |
| Public frontend | **Next.js 15 (App Router) + React 19 + TypeScript** | Contest directory = SEO-driven ব্যবসা; SSR/ISR ছাড়া অর্গানিক ট্রাফিক মরে যাবে |
| Admin panel | **Vite + React SPA** (আলাদা build, `admin.` subdomain) | Admin-এ SEO দরকার নেই; SPA দ্রুত ও হালকা |
| Data fetching | **TanStack Query v5** + cursor pagination | Cache, dedup, infinite scroll, ভালো UX |
| Auth (web) | Sanctum token, Next.js Route Handler-এ **httpOnly cookie**-তে রাখা | XSS-এ token চুরি হবে না, SSR-এও auth কাজ করবে |
| Auth (mobile) | Sanctum Bearer token (যেটা এখন আছে) | Android/iOS অ্যাপ একই API খাবে |
| Search | **Meilisearch** (পরে দরকার হলে Elasticsearch) | `LIKE '%q%'` স্কেলে সম্পূর্ণ অচল |
| Cache / Queue / Session | **Redis** (এখন তিনটাই `database` driver) | DB-কে cache হিসেবে ব্যবহার করা স্কেলে আত্মহত্যা |
| Log tables | Async write + **monthly partition** + retention policy | `api_logs`, `contest_view_logs` সবচেয়ে দ্রুত বাড়বে |
| Rollout | **Strangler pattern** — রুট ধরে ধরে React-এ সরানো | বিগ-ব্যাং rewrite = মাসখানেক সাইট অচল |

---

## 1. বর্তমান অবস্থার অডিট

### ১.১ যা আছে

- **Laravel 12**, PHP 8.2+, MySQL, Sanctum 4, Spatie Permission 7, AdminLTE 3
- **API v1** — [routes/api.php](routes/api.php)-এ ৪২টি endpoint (auth, home, app-config, contests, blog,
  pages, packages, favorites, devices, subscriptions, reports, support, link-unlock)
- **Response envelope** — [app/Support/ApiResponse.php](app/Support/ApiResponse.php) (`status`/`message`/`data`/`meta`)
- **Error normalization** — [bootstrap/app.php](bootstrap/app.php)-এ validation/auth/404/429 সব JSON-ified
- **API Resources** — Contest, Category, Country, BlogPost, Page, User, SubscriptionPackage, UserSubscription
- **Domain models** — ২৭টি model, subscription access control
  ([app/Services/SubscriptionAccessService.php](app/Services/SubscriptionAccessService.php))
- **Blade UI** — ৯২টি blade file (frontend + admin + AdminLTE vendor override)

### ১.২ যা নেই (গ্যাপ)

| গ্যাপ | প্রভাব |
|---|---|
| **Admin API নেই** — পুরা admin panel session-based Blade | React admin বানাতে ৮টা controller-এর API version লাগবে |
| **Scraping system নেই** — `docs/architecture.md` বলছে আছে, কিন্তু [migration 2026_05_23_000001](database/migrations/2026_05_23_000001_remove_contest_import_artifacts.php) `contest_sources` + `scraped_logs` drop করেছে; `app/Jobs`, `app/Console` ডিরেক্টরিই নেই | ডক আর কোডের drift; কনটেন্ট পাইপলাইন এখন ম্যানুয়াল |
| **Payment gateway নেই** — `payments` টেবিল আছে, integration নেই | Revenue flow অসম্পূর্ণ |
| **Image upload/variant নেই** — `banner_path` শুধু স্ট্রিং | মোবাইলে ভারী ইমেজ, CDN নেই |
| **Sitemap / JSON-LD / OG নেই** | SEO স্কোর কম |
| **API test নেই** — শুধু Breeze-এর ডিফল্ট auth test | Refactor করলে ভাঙা ধরার উপায় নেই |
| **CORS/Sanctum config** React origin-এর জন্য সেট নেই | Day-1 blocker |

### ১.৩ স্কেল-ব্লকার (কোড লেভেলে চিহ্নিত)

আজকের ট্রাফিকে এগুলো সমস্যা না, কিন্তু ইউজার বাড়লে এগুলোই আগে ভাঙবে:

1. **Full-table search** — `ContestController::applyFilters()`-এ `where('title','like','%'.$q.'%')`
   → কোনো index ব্যবহার হয় না; ৫ লাখ row-তে প্রতি সার্চে full scan।
2. **`whereDate()` index kill** — `SubscriptionAccessService`-এ `whereDate('viewed_on', today())`
   → MySQL `date(viewed_on) = ?` জেনারেট করে, ফলে `viewed_on`-এর index অকেজো। `viewed_on` এমনিতেই
   `date` কলাম, তাই `where('viewed_on', today())` লিখলেই index কাজে লাগত।
3. **প্রতি request-এ COUNT** — link-view limit চেক করতে প্রতিবার `link_view_logs` COUNT হয়।
4. **প্রতি API call-এ DB write** — [LogApiRequest](app/Http/Middleware/LogApiRequest.php) middleware
   প্রতি request-এ `api_logs`-এ একটা row লেখে → 2,000 req/s মানে শুধু লগের জন্যই 2,000 insert/s।
5. **প্রতি contest view-তে DB write** — `ContestController::show()`-এ synchronous `ContestViewLog::create()`।
6. **Offset pagination** — `paginate()` প্রতি কলে `COUNT(*)` চালায়; deep page-এ (`page=5000`) MySQL-কে
   ৭৫,০০০ row স্কিপ করতে হয়।
7. **Composite index নেই** — `contests`-এ `status` আর `deadline` আলাদা আলাদা index আছে, কিন্তু আসল
   query pattern `WHERE status=? ORDER BY published_at DESC` — এর জন্য composite দরকার।
8. **`link_view_logs` / `user_subscriptions`-এ lookup index নেই** — `(user_id, viewed_on)`,
   `(user_id, status, ends_at)` কোনোটাই নেই।
9. **`payments.transaction_id` unique নয়** — gateway webhook দুইবার আসলে ডাবল ক্রেডিট (idempotency bug)।
10. **`CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`** — তিনটাই MySQL-এর ঘাড়ে।
11. **Admin dashboard-এ ১৫+ aggregate query** — কোনো cache নেই (`Contest::count()`, `Payment::sum()` …)।
12. **`Category::withCount('contests')`** — প্রতি হোমপেজ লোডে correlated subquery।

---

## 2. টার্গেট আর্কিটেকচার

```
                          ┌─────────────────────────┐
     ব্রাউজার ────────────▶│  CDN (Cloudflare)       │
                          └──────────┬──────────────┘
                     ┌───────────────┴────────────────┐
                     ▼                                ▼
        ┌────────────────────────┐        ┌──────────────────────────┐
        │ Next.js (public web)   │        │ Vite React SPA (admin)   │
        │ SSR / ISR / RSC        │        │ static, S3 + CDN         │
        │ auth cookie relay      │        └────────────┬─────────────┘
        └───────────┬────────────┘                     │
                    │      HTTPS / JSON                │
                    └───────────────┬──────────────────┘
                                    ▼
                        ┌───────────────────────────┐
                        │ Load Balancer (nginx/ALB) │
                        └────────────┬──────────────┘
                                     ▼
                    ┌────────────────────────────────────┐
                    │ Laravel 12 API (Octane/FrankenPHP) │
                    │  /api/v1   ·   /api/admin/v1       │
                    └───┬─────────┬──────────┬───────────┘
                        │         │          │
          ┌─────────────▼──┐ ┌────▼─────┐ ┌──▼────────────┐
          │ MySQL primary  │ │  Redis   │ │ Meilisearch   │
          │  + N replicas  │ │ cache /  │ │  (contests)   │
          └────────────────┘ │ queue /  │ └───────────────┘
                             │ session  │
                             └────┬─────┘
                                  ▼
                     ┌──────────────────────────────┐
                     │ Queue workers (Horizon)      │
                     │ logs · mail · index · images │
                     └──────────────┬───────────────┘
                                    ▼
                     ┌──────────────────────────┐
                     │ S3 / R2 (media) + CDN    │
                     └──────────────────────────┘
```

**কেন public সাইটে Next.js:** এই প্রোডাক্টের ট্রাফিক আসে Google থেকে — "photography contest 2026",
"free photo contest", country/category ল্যান্ডিং পেজ। ক্লায়েন্ট-সাইড-only SPA-তে crawler-এর কাছে
খালি HTML যায়, ইনডেক্সিং অনিশ্চিত ও ধীর। Next.js দিলে পাওয়া যাবে:

- Contest detail পেজ **ISR** — CDN থেকেই সার্ভ হবে, API-তে হিটই যাবে না
- `generateMetadata()` দিয়ে per-page title/description/OG + JSON-LD (`Event` schema)
- `sitemap.ts` + `robots.ts` ডাইনামিক
- একই React কোডবেসে ক্লায়েন্ট ইন্টার‌্যাকটিভিটি

**কেন admin আলাদা SPA:** SEO অপ্রাসঙ্গিক, bundle বড় (table/chart/editor), public bundle ভারী করার
মানে নেই। আলাদা deploy = admin ভাঙলে public সাইট অক্ষত থাকে।

---

## 3. API লেয়ার প্ল্যান

### ৩.১ Contract স্ট্যান্ডার্ড (এখনকার envelope রেখেই)

```jsonc
// success
{ "status": true, "message": "Success", "data": [ ... ],
  "meta": { "next_cursor": "eyJpZCI6MTIzfQ", "per_page": 20 } }

// error
{ "status": false, "message": "...", "code": "SUBSCRIPTION_REQUIRED",
  "errors": {}, "data": null }
```

- সব error-এর জন্য একটা **`code` enum** ফাইল লাগবে (`app/Support/ErrorCode.php`) — React
  `message` string ম্যাচ করবে না, `code` ম্যাচ করবে।
- `meta`-তে offset pagination-এর পাশাপাশি **`next_cursor`** যোগ হবে (§8.3)।
- সব list endpoint-এ `?fields=` / `?include=` সাপোর্ট (over-fetch কমাতে; মোবাইলের জন্য জরুরি)।

### ৩.২ যেসব endpoint নতুন লাগবে

**Public (`/api/v1`)**

| Endpoint | কেন |
|---|---|
| `GET /categories`, `GET /countries`, `GET /tags` | React-এর filter dropdown; এখন শুধু nested আছে |
| `GET /contests/search?q=` | Meilisearch-backed, typo-tolerant |
| `GET /contests/filters` | facet count (category-wise, country-wise, fee range) |
| `POST /contests/submit` | Blade-এর `contests.submit.store`-এর API version |
| `GET /menus/{location}` | হেডার/ফুটার ডাইনামিক |
| `GET /advertisements?placement=` | sponsor slot |
| `POST /newsletter/subscribe` | ফুটার ফর্ম |
| `GET /seo/{routeName}` | `seo_settings` সার্ভ (অথবা `app-config`-এ bundle) |
| `GET /sitemap-feed?cursor=` | Next.js sitemap generation-এর জন্য পেজড feed |

**Admin (`/api/admin/v1`) — সম্পূর্ণ নতুন**

`auth:sanctum` + `role:Super Admin|Admin|Editor|Moderator` + **Policy** সহ:
`dashboard-stats`, `contests` (CRUD + bulk + status transition), `contest-sites`,
`categories`, `countries`, `tags`, `pages`, `menus`, `blog-posts`, `advertisements`,
`subscription-packages`, `members`, `payments`, `reports`, `contact-messages`,
`newsletter-subscribers`, `email-campaigns`, `settings`, `seo-settings`, `tracking-settings`,
`media/upload`.

> **নিয়ম:** Admin API-তে যত write, সব **Policy-gated** এবং `activity_log`-এ রেকর্ড হবে
> (spatie/laravel-activitylog)। এখন Blade-এ শুধু role middleware — resource-level ownership চেক নেই।

### ৩.৩ Versioning ও deprecation

- `/api/v1` কখনো breaking change পাবে না — নতুন ফিল্ড যোগ করা যাবে, মুছা/রিনেম নয়।
- Breaking দরকার হলে `/api/v2`, আর v1-এ `Sunset` header + `app-config`-এ `min_supported_version`
  (মোবাইল অ্যাপকে force-update দেখানোর জন্য)।

---

## 4. Auth ও Security

### ৪.১ ফ্লো

```
[Browser] ──login──▶ [Next.js Route Handler /api/auth/login]
                          │  server-side fetch
                          ▼
                     [Laravel POST /api/v1/auth/login]  ──▶ Sanctum token
                          │
              Set-Cookie: pc_token=<token>; HttpOnly; Secure; SameSite=Lax
                          ▼
[Browser] ──যেকোনো request──▶ [Next.js] ──Authorization: Bearer──▶ [Laravel]
```

Token কখনোই JS-এ পৌঁছাবে না → XSS-এ চুরি হবে না। SSR-এও `cookies()` থেকে token পড়ে authenticated
fetch করা যাবে। মোবাইল অ্যাপ সরাসরি Bearer token ব্যবহার করবে (কোনো পরিবর্তন নেই)।

### ৪.২ যা করতে হবে

- [ ] `config/cors.php` — allowed origin env-driven (`https://photocontests.com`, `https://admin.…`)
- [ ] Token expiry: `sanctum.expiration` = ৩০ দিন, refresh-on-use; admin token expiry ছোট (৮ ঘণ্টা)
- [ ] Token abilities: `['user']` vs `['admin']` — admin token দিয়ে public app বা উল্টোটা চালানো যাবে না
- [ ] `personal_access_tokens` lookup প্রতি request-এ DB hit → **Redis-এ token cache** (5 min TTL)
- [ ] Rate limit tier: guest 60/min · auth 180/min · admin 300/min · `auth/login` 5/min per IP+email
- [ ] Login/register/forgot-password-এ **Turnstile/reCAPTCHA** (5M user target মানে bot-ও টার্গেট করবে)
- [ ] Email verify না হলে link-unlock করতে দেওয়া হবে না (abuse control)
- [ ] Security headers: HSTS, CSP, `X-Content-Type-Options`, `Permissions-Policy`
- [ ] Admin panel-এ 2FA (TOTP) + optional IP allowlist
- [ ] `payments.transaction_id` **unique** + webhook idempotency key টেবিল

---

## 5. React অ্যাপ প্ল্যান

### ৫.১ Public — Next.js স্ট্রাকচার

```
web/
├─ app/
│  ├─ layout.tsx                    # header/footer, theme, analytics
│  ├─ page.tsx                      # হোম (RSC, ISR 300s)
│  ├─ contests/
│  │   ├─ page.tsx                  # listing (searchParams = filter state)
│  │   ├─ free/  paid/  deadline-soon/
│  │   └─ [slug]/page.tsx           # detail + generateMetadata + JSON-LD
│  ├─ categories/[slug]/page.tsx
│  ├─ countries/[slug]/page.tsx
│  ├─ blog/  pages/[slug]/  pricing/  submit-contest/
│  ├─ (auth)/login  register  forgot-password  reset-password/[token]
│  ├─ (dashboard)/u/dashboard  favorites  subscriptions  profile
│  ├─ api/auth/[...]/route.ts       # cookie relay
│  ├─ sitemap.ts  robots.ts  opengraph-image.tsx
├─ components/{ui,contest,layout,forms}/
├─ lib/{api-client.ts,query-keys.ts,auth.ts,seo.ts}
├─ hooks/{useContests,useFavorites,useLinkAccess}.ts
└─ types/api.d.ts                   # OpenAPI থেকে জেনারেটেড
```

**রেন্ডারিং স্ট্র্যাটেজি — স্কেলের জন্য সবচেয়ে গুরুত্বপূর্ণ টেবিল:**

| পেজ | কৌশল | Revalidate | কারণ |
|---|---|---|---|
| Home | ISR | 300s | সবার জন্য এক, ট্রাফিক সবচেয়ে বেশি |
| Contest listing | ISR + client filter | 300s | প্রথম পেজ static, filter করলে client fetch |
| Contest detail | **ISR + on-demand revalidate** | 3600s | ৫ লাখ পেজ; publish/update-এ webhook দিয়ে purge |
| Category / Country | ISR | 600s | SEO ল্যান্ডিং পেজ |
| Blog / Pages | ISR | 3600s | প্রায় স্ট্যাটিক |
| Pricing | ISR | 3600s | |
| User dashboard / favorites | CSR (TanStack Query) | — | per-user, cache অসম্ভব |
| Submission-link unlock | CSR only | — | কখনোই cache করা যাবে না |

> এই টেবিলটাই "হিউজ ট্রাফিক" সামলানোর আসল লিভার — ৮০–৯০% পেজ ভিউ CDN থেকে যাবে,
> Laravel-এ পৌঁছাবেই না।

### ৫.২ Admin — Vite React SPA

```
admin/src/
├─ app/{router.tsx, providers.tsx}
├─ features/{contests,members,payments,packages,ads,cms,email,settings,reports}/
│    └─ প্রতিটিতে: api.ts · hooks.ts · columns.tsx · Form.tsx · List.tsx
├─ components/{DataTable,Filters,Uploader,RichEditor,ConfirmDialog}/
└─ lib/{api.ts, auth.ts, permissions.ts}
```

- **DataTable:** TanStack Table + **server-side** pagination/sort/filter (ক্লায়েন্টে ১০ লাখ row আনা যাবে না)
- **Virtualization:** TanStack Virtual — লম্বা লিস্টেও DOM node ৩০–৪০টাই থাকবে
- **Bulk action:** সিলেক্টেড ID পাঠানো নয় — `filter + exclude` payload (৫০,০০০ row সিলেক্ট হতে পারে)
- **Export:** সরাসরি ডাউনলোড নয় → queue job → S3 signed URL → notification

### ৫.৩ শেয়ার্ড ফাউন্ডেশন

- **TypeScript types** — Laravel থেকে OpenAPI spec (`dedoc/scramble`) → `openapi-typescript` →
  `types/api.d.ts`। ম্যানুয়ালি টাইপ লেখা হবে না; API বদলালে TS build ভাঙবে — এটাই safety net।
- **TanStack Query** — `staleTime` 60s, `gcTime` 5min, retry 1, `queryKey` factory
- **Infinite scroll** — `useInfiniteQuery` + cursor (§8.3)
- **Form** — React Hook Form + Zod; Laravel-এর 422 `errors` অবজেক্ট → `setError` ম্যাপার
- **Error boundary** — 401 → refresh/logout · 402 `SUBSCRIPTION_REQUIRED` → paywall modal · 429 → backoff
- **i18n** — `next-intl`, day-1 থেকে ইংরেজি; পরে bn/es যোগ করতে রিফ্যাক্টর লাগবে না

### ৫.৪ Blade → React পেজ ম্যাপিং

| Blade | React রুট | API |
|---|---|---|
| `frontend/home` | `/` | `GET /home` |
| `frontend/contests/index` | `/contests` | `GET /contests` |
| `frontend/contests/show` | `/contests/[slug]` | `GET /contests/{slug}` + `POST …/unlock-link` |
| `frontend/contests/submit` | `/submit-contest` | `POST /contests/submit` *(নতুন)* |
| `frontend/blog/*` | `/blog`, `/blog/[slug]` | `GET /blog` |
| `frontend/pages/show` | `/pages/[slug]` | `GET /pages/{slug}` |
| `frontend/pricing` | `/pricing` | `GET /packages` |
| `user/dashboard` | `/u/dashboard` | `GET /user/profile` |
| `profile/edit` | `/u/profile` | `PATCH /auth/profile` |
| `auth/*` | `/(auth)/*` | `POST /auth/*` |
| `admin/dashboard` | admin `/` | `GET /admin/v1/dashboard-stats` *(নতুন)* |
| `admin/contests/*` | admin `/contests` | `/admin/v1/contests` *(নতুন)* |
| `admin/*` (বাকি ৭টা) | admin routes | সংশ্লিষ্ট নতুন API |

---

## 6. স্কেল প্ল্যান — Database

### ৬.১ Index (Phase 0-এই করতে হবে — সবচেয়ে সস্তা, সবচেয়ে বড় লাভ)

```php
// contests — আসল query pattern অনুযায়ী composite
$table->index(['status', 'published_at'], 'contests_status_published_idx');
$table->index(['status', 'deadline'], 'contests_status_deadline_idx');
$table->index(['status', 'category_id', 'published_at'], 'contests_status_cat_pub_idx');
$table->index(['status', 'country_id', 'published_at'], 'contests_status_country_pub_idx');
$table->index(['status', 'entry_fee'], 'contests_status_fee_idx');

// link_view_logs — daily limit চেকের hot path
$table->index(['user_id', 'viewed_on'], 'lvl_user_date_idx');
$table->index(['ip_address', 'viewed_on'], 'lvl_ip_date_idx');

// user_subscriptions — active subscription lookup
$table->index(['user_id', 'status', 'ends_at'], 'us_user_status_ends_idx');

// contest_view_logs / api_logs — reporting + cleanup
$table->index(['contest_id', 'created_at']);
$table->index(['created_at']);

// payments — idempotency
$table->unique(['gateway', 'transaction_id'], 'payments_gateway_txn_unique');
```

সাথে `SubscriptionAccessService`-এ `whereDate('viewed_on', …)` → `where('viewed_on', …)` বদল
(নাহলে উপরের index কাজ করবে না)।

> **সতর্কতা:** প্রোডাকশনে বড় টেবিলে index যোগ করতে `pt-online-schema-change` বা
> `gh-ost` ব্যবহার করতে হবে; সরাসরি `ALTER TABLE` টেবিল লক করে ফেলবে।

### ৬.২ Counter cache (COUNT query বাদ দেওয়া)

প্রতিবার COUNT না চালিয়ে denormalized কলাম:

| টেবিল | নতুন কলাম | কে আপডেট করবে |
|---|---|---|
| `contests` | `views_count`, `favorites_count`, `unlock_count` | queue job (batched increment) |
| `categories` | `contests_count` | contest publish/unpublish event |
| `countries` | `contests_count` | ঐ একই event |
| `users` | `favorites_count`, `last_active_at` | login/activity job |

আর **live counter** (যেমন "আজ কতবার লিংক দেখেছে") Redis-এ:
`INCR user:{id}:views:{YYYY-MM-DD}` + `EXPIRE 172800` — DB COUNT একেবারেই লাগবে না,
রাতে queue job দিয়ে DB-তে reconcile হবে।

### ৬.৩ Partitioning + retention (সবচেয়ে জরুরি স্কেল কাজ)

| টেবিল | মাসিক আনুমানিক গ্রোথ (1M MAU) | পরিকল্পনা |
|---|---|---|
| `api_logs` | ~500M row | DB-তে রাখা হবে না → ClickHouse/Loki, নাহলে ৭ দিনের retention |
| `contest_view_logs` | ~50M row | `RANGE PARTITION BY created_at` (মাসিক), 90 দিন পর drop partition |
| `link_view_logs` | ~10M row | মাসিক partition, ১৮০ দিন retention (billing audit) |
| `sessions` | — | Redis-এ সরানো হবে, টেবিলই থাকবে না |
| `jobs`/`failed_jobs` | — | Redis + Horizon |

`DELETE FROM … WHERE created_at < …` কখনোই চালানো যাবে না (কোটি row delete = replication lag)।
`ALTER TABLE … DROP PARTITION` instant।

### ৬.৪ Read replica

```php
// config/database.php
'mysql' => [
    'read'  => ['host' => explode(',', env('DB_READ_HOSTS'))],
    'write' => ['host' => env('DB_HOST')],
    'sticky' => true,   // write-এর পরপর same-request read primary থেকে
],
```

- Public read (contest list/detail/blog/pages) → replica
- Auth, payment, subscription, unlock → primary (`sticky` জরুরি)
- Admin reporting → আলাদা "analytics replica", যাতে ভারী query public সাইট স্লো না করে

### ৬.৫ ভবিষ্যতের বড় স্কেল (Phase 5, দরকার হলে)

- `users` ও per-user টেবিল (favorites, subscriptions, devices) → **hash sharding** by `user_id`
- Contest catalog রিড-হেভি, ছোট → shard লাগবে না, replica-ই যথেষ্ট
- Analytics পুরোপুরি ClickHouse-এ, MySQL শুধু OLTP

---

## 7. স্কেল প্ল্যান — Cache

### ৭.১ লেয়ার

```
1. CDN (Cloudflare)         → HTML/ISR page, image, JS/CSS       TTL 5m–1y
2. Next.js data cache       → fetch() dedup + revalidate         TTL 5m
3. Redis application cache  → API response, config, taxonomy     TTL 1m–24h
4. MySQL query cache        → নেই (MySQL 8-এ বাদ), তাই লেয়ার ৩-ই আসল
5. Browser (TanStack Query) → staleTime 60s
```

### ৭.২ কী কী cache হবে

| Key | TTL | Invalidation |
|---|---|---|
| `app_config` | 24h | settings save |
| `home_payload` | 5m | contest publish |
| `contest:{slug}` | 1h | ঐ contest save |
| `contests:list:{filter_hash}:{cursor}` | 2m | TTL-এর ভরসায় |
| `taxonomy:categories` / `countries` | 12h | taxonomy save |
| `menu:{location}` | 12h | menu save |
| `admin:dashboard_stats` | 5m | TTL |
| `user:{id}:link_status` | 60s | unlock action-এ forget |
| `token:{hash}` | 5m | logout-এ forget |

### ৭.৩ যেসব ফাঁদ এড়াতে হবে

- **Cache stampede** — জনপ্রিয় key expire হলে হাজারটা request একসাথে DB-তে যাবে।
  সমাধান: `Cache::flexible()` (Laravel 11+ SWR) অথবা `Cache::lock()` দিয়ে single-flight।
- **`Cache::forget()` ঝড়** — bulk contest update-এ হাজারটা key মোছার বদলে
  **version key** (`contests:v{n}`) bump করা।
- **Per-user cache** — 5M ইউজারের জন্য per-user key মানে Redis মেমরি বিস্ফোরণ। শুধু ছোট,
  short-TTL per-user key (link status) রাখা হবে; বাকি সব anonymous/shared।

---

## 8. স্কেল প্ল্যান — Search ও Pagination

### ৮.১ Meilisearch

- `contests` index: `title, organizer, description, category, country, tags, prize`
- Filterable: `status, category_id, country_id, entry_fee, deadline, is_free`
- Sortable: `published_at, deadline, views_count`
- Sync: Laravel Scout + queued indexing (`ScoutQueue`), publish/update/delete event-এ
- Facet count সরাসরি Meilisearch থেকে → `GET /contests/filters` DB-কে ছোঁবেই না

### ৮.২ কেন Meilisearch, Elasticsearch নয়

৫ লাখ contest = Meilisearch-এর জন্য ছোট ডেটাসেট; একটা ২GB RAM নোডেই চলবে, অপারেশনাল খরচ প্রায় শূন্য,
typo-tolerance ডিফল্ট। ৫ কোটি ডকুমেন্ট বা complex aggregation লাগলে তখন Elasticsearch — সেটা
Phase 5-এর সিদ্ধান্ত, আগে নয়।

### ৮.৩ Cursor pagination

```php
$contests = Contest::query()
    ->select([...])                       // SELECT * নয়
    ->where('status', 'published')
    ->orderByDesc('published_at')->orderByDesc('id')   // tie-breaker জরুরি
    ->cursorPaginate($request->integer('per_page', 20));

return $this->success(ContestResource::collection($contests)->resolve(), meta: [
    'next_cursor' => $contests->nextCursor()?->encode(),
    'per_page'    => $contests->perPage(),
]);
```

- `total` কখনোই রিয়েল-টাইমে গোনা হবে না — approximate count Redis-এ, ৫ মিনিটে রিফ্রেশ
- Admin table-এ offset pagination থাকতে পারে, কিন্তু **max page ক্যাপ** (যেমন ১০০০) থাকবে
- Mobile/infinite scroll সব cursor-based
- **Backward compatible:** `?page=` এলে পুরনো offset behavior, `?cursor=` এলে নতুনটা — মোবাইল
  অ্যাপের পুরনো ভার্সন ভাঙবে না

---

## 9. স্কেল প্ল্যান — Write path, Queue ও Logging

### ৯.১ Write amplification কমানো

| এখন | পরে |
|---|---|
| প্রতি API call → `api_logs` insert | Sampling (১%) + queue batch insert; বা পুরোপুরি stdout → Loki/ClickHouse |
| প্রতি contest view → `contest_view_logs` insert | Redis buffer (`LPUSH`) → প্রতি ১ মিনিটে batch insert job |
| প্রতি unlock → COUNT + insert | Redis `INCR` + queue-এ audit row |
| Counter update | Redis atomic increment, রাতে DB reconcile |

**Redis buffer প্যাটার্ন:**

```
request → Redis LPUSH view_buffer {contest_id, user_id, ts}
scheduled job (প্রতি ১ মিনিট) → LRANGE + LTRIM → একটাই bulk INSERT (৫,০০০ row)
```

৫০,০০০ individual insert → ১০টা bulk insert। DB-র উপর চাপ ~৫০০ গুণ কমে।

### ৯.২ Queue ও Horizon

| Queue | কাজ | Worker |
|---|---|---|
| `critical` | payment webhook, subscription activation | 4 |
| `default` | email, notification, favorite sync | 8 |
| `logs` | view-log flush, api-log flush | 4 |
| `search` | Meilisearch index sync | 4 |
| `media` | image resize/webp/avif | 4 |
| `bulk` | export, email campaign, bulk contest ops | 2 |

- Redis queue + **Horizon** (auto-scaling, failed job UI, metrics)
- সব job **idempotent** ও `ShouldBeUnique` যেখানে প্রযোজ্য
- Email campaign → `Bus::batch()` + chunk (৫ লাখ subscriber একসাথে নয়)

### ৯.৩ Scheduler

| কাজ | সময় |
|---|---|
| Expired contest → `archived` | প্রতি ঘণ্টা |
| Subscription expiry → `expired` + notify | প্রতি ঘণ্টা |
| View-log buffer flush | প্রতি মিনিট |
| Counter reconcile | রাত ৩টা |
| Old partition drop | মাসিক |
| Sitemap regenerate + ISR purge | প্রতি ৬ ঘণ্টা |
| Deadline reminder push/email | দৈনিক |

---

## 10. Media ও CDN

- Upload → S3/Cloudflare R2 (`FILESYSTEM_DISK=s3`), লোকাল ডিস্কে কিছু থাকবে না
- Queue-তে variant জেনারেট: `320w, 640w, 1024w, 1600w` × `webp/avif`
- React-এ `next/image` + `srcset` → মোবাইলে ৫–১০ গুণ কম bytes
- Direct-to-S3 presigned upload (ফাইল Laravel-এর ভেতর দিয়ে যাবে না)
- CDN cache 1 year + content-hash filename
- সব static asset (JS/CSS/font) CDN থেকে, immutable

---

## 11. Infrastructure টপোলজি

### ধাপে ধাপে (খরচ অনুযায়ী)

| স্টেজ | ট্রাফিক | সেটআপ |
|---|---|---|
| **S1** এখন | < 10K MAU | ১টা VPS: nginx + PHP-FPM + MySQL + Redis; Next.js একই সার্ভারে PM2 |
| **S2** | 100K MAU | App সার্ভার ২টা + LB; MySQL আলাদা; Redis আলাদা; Next.js → Vercel/আলাদা নোড; S3 + CDN |
| **S3** | 1M MAU | App ৪–৮টা (Octane/FrankenPHP); MySQL primary + ২ replica; Redis cluster; Meilisearch নোড; Horizon ২ নোড; ClickHouse (analytics) |
| **S4** | 5M+ MAU | Multi-AZ, autoscaling group, DB proxy (ProxySQL), read replica ৪+, CDN-এ ৯০%+ hit ratio |

- **PHP runtime:** Phase 3-এ **Laravel Octane (FrankenPHP)** — প্রতি request-এ bootstrap বাদ,
  থ্রুপুট ২–৪ গুণ। শর্ত: static/singleton state leak ঠিক করতে হবে।
- **Deploy:** Docker image + GitHub Actions → zero-downtime rolling
- **Config:** সব secret env/Secrets Manager-এ, `config:cache` বাধ্যতামূলক

---

## 12. Observability

| স্তর | টুল | কী দেখব |
|---|---|---|
| APM | Laravel Pulse / Sentry Performance | slow query, slow route, queue depth |
| Error | Sentry (Laravel + Next.js + admin SPA) | exception, JS error, source map সহ |
| Metrics | Prometheus + Grafana | RPS, p50/p95/p99, cache hit %, replica lag, Redis memory |
| Log | Loki / CloudWatch (JSON structured) | request_id দিয়ে end-to-end trace |
| Uptime | Better Stack | `/up` health + critical endpoint |
| RUM | Vercel Analytics / GA4 | LCP, INP, CLS (SEO র‍্যাংকিং ফ্যাক্টর) |

**SLO:** API p95 < 200ms · error rate < 0.5% · uptime 99.9% · LCP < 2.5s (mobile)
**Alert:** replica lag > 5s · queue depth > 10K · error rate > 1% (5 মিনিট) · Redis memory > 80%

---

## 13. Testing ও CI/CD

**Backend**
- প্রতিটি API endpoint-এ Feature test (success + validation + auth + permission)
- Contract test: OpenAPI spec-এর সাথে response ম্যাচ
- Critical path: subscription limit, unlock flow, payment webhook idempotency
- Load test: k6 দিয়ে `/contests`, `/contests/{slug}`, `/home` — 2,000 RPS টার্গেট
- টার্গেট coverage: service + controller-এ ৭০%+

**Frontend**
- Vitest (unit/hook) · React Testing Library (component) · Playwright (E2E: register → browse → unlock → subscribe)
- Lighthouse CI: performance ≥ 90, SEO = 100
- Visual regression মূল ৫টা পেজে

**Pipeline**
`lint (Pint/ESLint) → typecheck → unit → feature → build → staging deploy → E2E → manual approve → production`

---

## 14. Migration কৌশল (Strangler Pattern)

বিগ-ব্যাং rewrite করা হবে না। nginx/CDN-এ রুট ধরে ধরে ট্রাফিক সরানো হবে:

```
পর্ব A: সব রুট → Laravel Blade (আজকের অবস্থা)
পর্ব B: /contests/*, /categories/*, /countries/*  → Next.js   (বাকি সব Blade)
পর্ব C: /, /blog/*, /pages/*, /pricing            → Next.js
পর্ব D: /login, /register, /u/*                    → Next.js
পর্ব E: /admin/*                                   → React SPA
পর্ব F: Blade view + Frontend/Admin controller ডিলিট
```

**প্রতিটি পর্বে যা মানতে হবে**

1. **URL হুবহু এক থাকবে** — `/contests/{slug}` যেমন আছে তেমনই; স্লাগ বদলালে SEO র‍্যাংক হারাবে
2. পুরনো URL বদলাতেই হলে **301 redirect** ম্যাপ
3. `<link rel="canonical">`, meta, JSON-LD আগে থেকে বেশি বা সমান হতে হবে
4. Rollback = nginx-এ এক লাইন বদল (Blade রুট আগের পর্বে ডিলিট হয়নি)
5. প্রতি পর্বের পরে Search Console-এ coverage + impression মনিটর (২ সপ্তাহ), ধস নামলে rollback

---

## 15. Phase-wise রোডম্যাপ

> সময়ের হিসাব ১ জন full-stack ডেভেলপারের ধরে। ২ জন হলে Phase 1 আর 2 সমান্তরালে চলতে পারে।

### Phase 0 — Foundation ও Quick Wins ✅ *(সম্পন্ন — 2026-09-09)*
**লক্ষ্য:** React লেখার আগেই backend-কে API-ready ও স্কেল-সেফ করা।

- [x] Redis চালু — `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` = redis
      (`predis` ক্লায়েন্ট; cache/queue/session আলাদা Redis DB-তে)
- [x] §6.1-এর সব index migration + `whereDate` ফিক্স
- [x] `payments` unique constraint + `PaymentRecorder` idempotency
- [x] CORS (`config/cors.php`) + Sanctum expiry/ability + tiered rate limit
- [x] OpenAPI (Scramble) + TS type generation পাইপলাইন (`npm run api:sync`)
- [x] `ErrorCode` enum + envelope-এ `next_cursor` (offset fallback সহ)
- [x] বিদ্যমান ৩৯টা endpoint-এর Feature test (১১১ টেস্ট, ৩৬৭ assertion)
- [x] `docs/architecture.md` ঠিক করা (scraping সেকশন সরানো হয়েছে)

**বোনাস (Phase 3 থেকে এগিয়ে আনা, কারণ এগুলোই সবচেয়ে বড় ব্লকার ছিল):**

- [x] `LIKE '%q%'` → FULLTEXT index + `ContestSearch` (Meilisearch-এ যাওয়ার seam)
- [x] api-log sampling (১%) + Redis buffer → বাল্ক insert (`telemetry:flush`)
- [x] contest-view log queue/buffer-এ সরানো
- [x] log retention job (`telemetry:prune`) + scheduler
- [x] read replica config (`DB_READ_HOSTS`, sticky)
- [x] home payload + site settings cache

**যা এখনো বাকি:** Horizon ইনস্টল (Windows-এ `pcntl` নেই, ডিপ্লয় সার্ভারে করতে হবে)

**Deliverable:** স্থিতিশীল, ডকুমেন্টেড, টেস্ট করা API + generated TS types ✅

### Phase 1 — Public React সাইট *(চলমান — শুরু 2026-09-09)*

**Part A — API prerequisites ✅ (§3.2-এর নতুন endpoint, ৩৯ → ৫১):**

- [x] `GET /categories`, `/countries`, `/tags` — filter dropdown
- [x] `GET /contests/search`, `GET /contests/filters` (facet count)
- [x] `POST /contests/submit` — Blade ফর্মের সাথে শেয়ার্ড `ContestSubmissionService`
- [x] `GET /menus/{location}`, `GET /advertisements`, `GET /seo/{routeName}`
- [x] `POST /newsletter/subscribe` (resubscribe-safe)
- [x] `GET /sitemap-feed` (cursor-paged), `GET /sitemap-counts`

**Part B — Next.js অ্যাপ (`web/`) ✅ মূল কাঠামো:**

- [x] Next 16 + React 19 + Tailwind 4 scaffold, layout, header/footer, ফুটার newsletter
- [x] auth cookie relay (login/register/logout/forgot) — টোকেন httpOnly কুকিতে, JS-এ কখনো নয়
- [x] Home (static, 5m), contest listing + URL-driven filter, contest detail (SSG + on-demand purge)
- [x] Free/Paid/Deadline-soon, Category, Country, Blog, Pages, Pricing, Submit contest
- [x] Unlock/paywall ফ্লো — ৪০২ → pricing, ৪০১ → login
- [x] SEO: `generateMetadata`, JSON-LD `Event`, sitemap (cursor feed থেকে), robots
- [x] OpenAPI → `src/types/api.d.ts` codegen; `tsc`, eslint, `next build` — সব পরিষ্কার
- [x] End-to-end যাচাই: detail পেজ cold 1.0s → cached 4ms

**Part C — সাইন-ইন এরিয়া ও password reset ✅:**

- [x] `/u/dashboard` — quota, saved count, plan, recently viewed
- [x] `/u/favorites` — list + remove (named relay, generic proxy নয়)
- [x] `/u/subscriptions` — active plan + history table
- [x] `/u/profile` — নাম/ইমেইল, পাসওয়ার্ড বদল, অ্যাকাউন্ট ডিলিট (পাসওয়ার্ড কনফার্মেশন সহ)
- [x] `POST /auth/reset-password` (নতুন endpoint) + `/reset-password/[token]` পেজ
- [x] Reset ইমেইল config-driven (`FRONTEND_URL`) — Blade ফলব্যাক অক্ষত
- [x] Reset করলে সব টোকেন revoke হয়

**Part D — টেস্ট ও CI ✅:**

- [x] Playwright E2E — ৩৫টা টেস্ট (public/SEO, auth, account, paywall)
- [x] নিজস্ব throwaway sqlite DB + seed, dev ডেটা ছোঁয় না
- [x] GitHub Actions CI — PHP 8.2/8.4 ম্যাট্রিক্স, pint, composer audit,
      web lint/typecheck/build, OpenAPI contract drift চেক, E2E
- [x] Rate limit config-driven (`config/rate_limits.php`)

**Part E — SEO সম্পূর্ণ ✅:**

- [x] OG image generation — প্রতি contest-এ জেনারেটেড সোশ্যাল কার্ড
- [x] soft-404 তদন্ত ও প্রশমন — মেপে দেখা গেছে `notFound()` Next 16-এ সব
      রেন্ডারিং মোডেই ২০০ দেয়, তাই ISR ছাড়ার কোনো লাভ নেই; আসল প্রতিকার
      `robots: noindex`, যা আগে থেকেই ছিল আর এখন E2E-তে গার্ড করা
- [x] out-of-range পেজ (`?page=1001`) noindex + ৪০৪
- [x] filtered/paginated view গুলো canonical হিসেবে মূল listing দেখায়

**যা এখনো বাকি:**

- [ ] Infinite scroll (`useInfiniteQuery` + cursor) — তখনই TanStack Query যোগ হবে
- [ ] Lighthouse CI
- [ ] Listing/landing রুটে PPR — Next 16-এ `cacheComponents` দিয়ে সম্ভব, কিন্তু
      experimental আর পুরো অ্যাপে `use cache` রিফ্যাক্টর লাগে

> **§5.3 থেকে সরে আসা:** TanStack Query / React Hook Form / Zod ইনস্টল করা হয়নি।
> ফর্মগুলো plain `FormData` পোস্ট করে, লিস্ট server-rendered আর mutation-এর পর
> `router.refresh()` — সহজ, ক্লায়েন্ট ক্যাশ লাগে না। Infinite scroll যোগ করার
> সময় TanStack Query ফিরিয়ে আনতে হবে।

**Deliverable:** পূর্ণ public সাইট React-এ, Blade এখনো ফলব্যাক

### Phase 2 — Admin React Panel *(৪–৫ সপ্তাহ)*
- [ ] `/api/admin/v1` — ২০টা resource, Policy, activity log
- [ ] React admin shell: auth, RBAC-driven menu, DataTable, form, uploader
- [ ] Contest CRUD + bulk + status workflow; Members; Payments; Packages
- [ ] CMS (pages/blog/menus/SEO/settings/ads), Email marketing, Reports
- [ ] Dashboard (cached stats + chart)

**Deliverable:** AdminLTE বাদ; ৯২টা Blade ফাইলের বড় অংশ ডিলিট

### Phase 3 — Scale Hardening *(৩–৪ সপ্তাহ)*
- [ ] Meilisearch + Scout, facet API
- [ ] Cursor pagination সব list endpoint-এ
- [ ] Redis buffer + batch insert (view log, api log)
- [ ] Counter cache + nightly reconcile
- [ ] Log টেবিল partition + retention job
- [ ] Read replica + sticky
- [ ] S3 + image variant + CDN
- [ ] Octane/FrankenPHP
- [ ] k6 load test → 2,000 RPS পর্যন্ত টিউন

**Deliverable:** যাচাই করা ক্যাপাসিটি নাম্বার, বটলনেক ডকুমেন্টেড

### Phase 4 — Growth ফিচার *(৪+ সপ্তাহ)*
- [ ] Payment gateway (Stripe/PayPal + bKash/Nagad) — webhook idempotency সহ
- [ ] Push notification (FCM — `user_devices` টেবিল প্রস্তুত আছে)
- [ ] Scraping/ingestion পাইপলাইন ফিরিয়ে আনা (source + queue + dedupe hash + admin review)
- [ ] Personalized recommendation, saved search + alert
- [ ] ClickHouse analytics + admin insight
- [ ] Mobile app একই API-তে (React Native, চাইলে web-এর সাথে কোড শেয়ার)

### Phase 5 — শুধু দরকার হলে
- [ ] Sharding, multi-region, Elasticsearch, GraphQL BFF, edge compute

---

## 16. ঝুঁকি ও প্রশমন

| ঝুঁকি | সম্ভাবনা | প্রভাব | প্রশমন |
|---|---|---|---|
| React মাইগ্রেশনে SEO র‍্যাংক পড়া | মাঝারি | **উচ্চ** | ISR/SSR বাধ্যতামূলক, URL অপরিবর্তিত, ধাপে ধাপে rollout, Search Console মনিটরিং |
| Blade + React ডাবল মেইনটেন্যান্স | উচ্চ | মাঝারি | পর্বের সময়সীমা কড়া, পর্ব শেষ হলেই Blade ডিলিট |
| API/UI contract drift | উচ্চ | মাঝারি | OpenAPI → TS codegen; contract test CI-তে |
| Redis/Meilisearch অপারেশনাল বোঝা | মাঝারি | মাঝারি | ম্যানেজড সার্ভিস (Upstash/Meilisearch Cloud) দিয়ে শুরু |
| স্কেলে খরচ বেড়ে যাওয়া | মাঝারি | মাঝারি | CDN hit ratio টার্গেট ৯০%+; খরচের বড় অংশ CDN-এ সরানো |
| Octane-এ state leak বাগ | মাঝারি | উচ্চ | Staging-এ ২ সপ্তাহ, ধাপে ধাপে rollout |
| Admin API-তে permission ফাঁক | মাঝারি | **উচ্চ** | Policy বাধ্যতামূলক + প্রতি endpoint-এ permission test |
| একজন ডেভে টাইমলাইন স্লিপ | উচ্চ | মাঝারি | Phase 1 আর 2 আলাদা deliverable — একটা লেট হলেও অন্যটা শিপ করা যায় |

---

## 17. এখনই করার মতো ১০টা কাজ (অগ্রাধিকার ক্রমে)

1. `.env`-এ Redis চালু (cache/queue/session) + Horizon ইনস্টল
2. §6.1-এর index migration লেখা ও চালানো
3. `SubscriptionAccessService`-এ `whereDate` → `where` ফিক্স (index তখনই কাজ করবে)
4. `LogApiRequest`-কে queued/sampled করা
5. `ContestViewLog::create()` → queue job
6. `payments`-এ unique constraint + webhook idempotency
7. `config/cors.php` + Sanctum config React origin-এর জন্য
8. Scramble ইনস্টল → OpenAPI spec → `openapi-typescript` স্ক্রিপ্ট
9. বিদ্যমান ৪২টা endpoint-এর Feature test
10. `next-app` scaffold + শুধু হোম পেজ ISR-এ চালিয়ে end-to-end প্রমাণ করা

---

## 18. সংক্ষিপ্ত ক্যাপাসিটি হিসাব

**অনুমান:** 1M MAU, প্রতি ইউজার/মাসে ২০ পেজ ভিউ = ২ কোটি পেজ ভিউ/মাস ≈ গড় ৮ req/s,
peak (২০×) ≈ **১৬০ req/s**; ভাইরাল/সিজনাল স্পাইকে ২,০০০ req/s ধরে ডিজাইন।

| লেয়ার | ক্যাপাসিটি | নোট |
|---|---|---|
| CDN | ~90% হিট | Laravel-এ পৌঁছাবে ~২০০ req/s |
| Laravel (Octane, ৪ নোড) | ~২,০০০ req/s | প্রতি নোড ~৫০০ req/s (cached read) |
| MySQL primary | ~৫,০০০ QPS | write + sticky read |
| Read replica ×২ | ~১০,০০০ QPS | public read |
| Redis | ~১ লাখ ops/s | single node-ই যথেষ্ট, cluster পরে |
| Meilisearch | ~১,০০০ search/s | ৫ লাখ ডকুমেন্টে |

**বটলনেক ক্রম (যেটা আগে ভাঙবে):** ① log write → ② search → ③ COUNT query → ④ PHP-FPM worker
→ ⑤ DB connection pool। উপরের প্ল্যানে এই পাঁচটাই ক্রমানুসারে ধরা হয়েছে।

---

## 19. পরবর্তী সিদ্ধান্ত (আপনার কনফার্মেশন দরকার)

1. **Next.js নাকি Vite SPA public সাইটে?** — উপরে Next.js ধরে নেওয়া হয়েছে (SEO)। Vite SPA চাইলে
   §5.1 আর Phase 1 বদলাবে, আর অর্গানিক ট্রাফিকের ঝুঁকি নিতে হবে।
2. **হোস্টিং** — নিজের VPS নাকি ম্যানেজড (Vercel + Forge/Ploi)? খরচ ও §11-এর টপোলজি এতে বদলাবে।
3. **টাইমলাইন ও টিম সাইজ** — ১ জন ধরে ~১৫–১৭ সপ্তাহ (Phase 0–3)। ডেডলাইন থাকলে স্কোপ কাটতে হবে।
4. **Scraping ফিরিয়ে আনা হবে কি?** — কনটেন্ট ভলিউমের পুরো কৌশল এর উপর নির্ভর করে।
5. **Payment gateway অগ্রাধিকার** — আন্তর্জাতিক (Stripe/PayPal) নাকি লোকাল (bKash/Nagad) আগে?
