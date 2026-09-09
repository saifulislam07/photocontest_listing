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
| `npm run e2e` | Playwright end-to-end suite |
| `npm run e2e:ui` | The same suite in Playwright's UI mode |

## End-to-end tests

`npm run e2e` starts both servers itself and seeds a throwaway sqlite database
(`database/e2e.sqlite`), so it never touches development data and needs no
setup beyond `npm ci` and `npx playwright install chromium`.

It drives the real API rather than a mock, because everything worth covering
here — the httpOnly cookie relay, the paywall, envelope shapes — lives in the
seam between the two, which a mock would paper over.

Two things worth knowing when writing tests here:

- **Wait for hydration before interacting.** Playwright's auto-wait proves an
  element is in the DOM, not that React has taken over. `goto()` in
  `e2e/helpers.ts` waits for a signal that the client bundle is running.
- **Scope form selectors to `<main>`.** The footer has its own newsletter
  input, so an unscoped `getByLabel("Email")` matches two elements.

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
| `/u/*`, `/reset-password/[token]` | Dynamic | never cached |
| Everything under `/api/` | Dynamic | never cached |

The listing routes are dynamic because filter state lives in the URL and
reading `searchParams` opts a route out of static rendering. That is a
deliberate trade: URL-driven filters are shareable and indexable, which is the
reason for using Next.js at all. Partial Prerendering would give both — a
static shell with the filtered results streamed in — and is the natural next
step for those routes.

### Known issue: `notFound()` responds 200

In Next 16.3.4, `notFound()` renders the not-found UI but returns **200**. A
route that does nothing but call `notFound()` behaves the same way, so this is
Next's behaviour, not a consequence of anything here.

Measured across every rendering mode in a production build:

| Route setup | Bad slug | Valid page |
|---|---|---|
| ISR (`generateStaticParams` + `revalidate`) | 200 | cached, `x-nextjs-cache: HIT` |
| No `generateStaticParams` (dynamic) | 200 | `no-store`, ~200 ms every request |
| `force-dynamic`, clean `.next` cache | 200 | — |
| Unknown route (Next's own 404) | 404 | — |

So there is no trade to make: dropping ISR would cost all the caching and fix
nothing. **The mitigation is the robots tag.** Every route that can 404 returns
`robots: { index: false, follow: false }` from `generateMetadata`, which is what
actually keeps junk URLs out of the index — a soft 404's real harm. E2E asserts
it on bad slugs and on out-of-range pages, so it cannot regress silently.

Revisit when Next fixes the status code.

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

No **public** page calls `cookies()` — the session is resolved client-side
through `useSession()` so those pages stay statically renderable. That
constraint is why `UserMenu` and `UnlockLink` are client components.

`/u/*` is the exception and reads the cookie directly in Server Components:
those pages are per-user and therefore dynamic anyway, so there is nothing to
protect. Its layout sets `dynamic = "force-dynamic"` to say so explicitly.
Writes from those pages go through named relays (`/api/profile`,
`/api/password`, `/api/account`, `/api/favorites/[slug]`) rather than a generic
proxy: the httpOnly cookie exists so injected script cannot use the token, and
an open pass-through would hand that capability straight back.

### Password reset

The reset mail points at whichever front end `FRONTEND_URL` names, falling back
to the Blade routes when it is unset — both front ends are live during the
migration. Completing a reset revokes every token the user holds, so they log
in fresh afterwards.

## Layout

```
src/
├─ app/
│  ├─ api/            relay + revalidation route handlers (never cached)
│  ├─ (auth)/         login, register, forgot-password, reset-password/[token]
│  ├─ u/              signed-in area: dashboard, favorites, subscriptions, profile
│  ├─ contests/       listing, free/paid/deadline-soon, [slug] detail
│  ├─ categories/  countries/  blog/  pages/  pricing/  submit-contest/
│  └─ sitemap.ts  robots.ts
├─ components/{layout,contest,forms,account}/
├─ hooks/useSession.ts
├─ lib/
│  ├─ api-client.ts   the only place that talks to Laravel
│  ├─ queries.ts      one function per page section, with its cache policy
│  ├─ auth.ts         server-side session helpers
│  └─ types.ts        domain shapes
└─ types/api.d.ts     generated from the OpenAPI spec — do not edit
```

## SEO

- Per-page `generateMetadata`, with `Event` JSON-LD on contest detail.
- Social cards are generated per contest by
  `src/app/contests/[slug]/opengraph-image.tsx` — there are too many contests
  to design cards by hand. Satori (the renderer) requires an explicit `display`
  on any element with more than one child, and fails into an *empty 200* when
  that rule is broken, so the E2E test asserts the byte size rather than just
  the status.
- Filtered and paginated listings all declare the unfiltered listing as
  canonical, so combinations of `?q=` and `?category_id=` cannot bloat the
  index.
- Out-of-range pages (`?page=1001`) are `noindex` as well as 404-rendered.

## Not built yet

Phase 1 in `plan.md` also covers infinite scroll on the listing and Lighthouse
CI.

Note on dependencies: plan §5.3 specifies TanStack Query, React Hook Form and
Zod. None are installed, because the forms here post plain `FormData` and the
lists are server-rendered with `router.refresh()` after a mutation — simpler,
and it needs no client cache. Infinite scroll (`useInfiniteQuery` + cursor) is
the point at which TanStack Query earns its place; add it then.
