# Public web app (Next.js)

The public front end for the photo contest platform. It talks to the Laravel
API in the parent directory over HTTP and holds no database of its own.

See [`../plan.md`](../plan.md) §5.1 for the architecture this implements.

## Running it

The API has to be running first — this app is a client, not a fallback.

```bash
# in the repo root
php artisan serve --port=8000

# here
cp .env.example .env.local     # then point NEXT_PUBLIC_API_URL at the API
npm install
npm run dev
```

| Script | What it does |
|---|---|
| `npm run dev` | Development server |
| `npm run build` | Production build (needs the API reachable) |
| `npm run api:types` | Regenerate `src/types/api.d.ts` from the API's OpenAPI spec |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run lint` | ESLint |

When the API contract changes, run `npm run api:sync` in the repo root and
`npm run api:types` here. The build then fails on anything that no longer
matches — that is the point of generating the types rather than writing them.

## Rendering strategy

This is the lever that keeps most traffic off Laravel (plan §5.1). `npm run
build` prints the actual status of every route; keep an eye on it, because one
`cookies()` call in a Server Component silently turns a whole route dynamic.

| Route | Status | Revalidate |
|---|---|---|
| `/` | Static | 5 min |
| `/contests/[slug]` | SSG, generated on demand | 1 hour + on-demand purge |
| `/blog`, `/blog/[slug]`, `/pages/[slug]`, `/pricing` | Static / SSG | 1 hour |
| `/submit-contest` | Static | 10 min |
| `/contests`, `/contests/free|paid|deadline-soon` | Dynamic | — |
| `/categories/[slug]`, `/countries/[slug]` | Dynamic | — |
| Everything under `/api/` | Dynamic | never cached |

The listing routes are dynamic because filter state lives in the URL and
reading `searchParams` opts a route out of static rendering. That is a
deliberate trade: URL-driven filters are shareable and indexable, which is the
reason for using Next.js at all. Partial Prerendering would give both — a
static shell with the filtered results streamed in — and is the natural next
step for those routes.

### Cache invalidation

Contest pages are cached for an hour, which is too long to wait after an editor
publishes something. Laravel should call:

```
POST /api/revalidate
{ "secret": "<REVALIDATE_SECRET>", "tags": ["contest:<slug>", "contests"] }
```

Tags are set per query in `src/lib/queries.ts`. Purging by tag is the only
workable granularity at half a million contests.

## Auth

The Sanctum token never reaches the browser as a readable value (plan §4.1):

1. The form posts to this app's own `/api/auth/login`.
2. That handler calls Laravel and puts the token in an **httpOnly** cookie.
3. Only the user object is returned to the page.
4. Later calls that need the token go through a relay route
   (`/api/contests/[slug]/unlock`, `/api/link-view-status`) which reads the
   cookie server-side.

Nothing in `src/app/**/page.tsx` calls `cookies()` — the session is resolved
client-side through `useSession()` so pages stay statically renderable. That
constraint is the reason `UserMenu` and `UnlockLink` are client components.

## Layout

```
src/
├─ app/
│  ├─ api/            relay + revalidation route handlers (never cached)
│  ├─ (auth)/         login, register, forgot-password
│  ├─ contests/       listing, free/paid/deadline-soon, [slug] detail
│  ├─ categories/  countries/  blog/  pages/  pricing/  submit-contest/
│  └─ sitemap.ts  robots.ts
├─ components/{layout,contest,forms}/
├─ hooks/useSession.ts
├─ lib/
│  ├─ api-client.ts   the only place that talks to Laravel
│  ├─ queries.ts      one function per page section, with its cache policy
│  ├─ auth.ts         server-side session helpers
│  └─ types.ts        domain shapes
└─ types/api.d.ts     generated from the OpenAPI spec — do not edit
```

## Not built yet

Phase 1 in `plan.md` also covers the signed-in area (`/u/dashboard`,
favorites, subscriptions, profile), password reset by token, OG image
generation, and the Playwright and Lighthouse CI suites.
