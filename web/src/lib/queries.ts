import { apiData, apiDataOrNull, apiListOrEmpty } from "./api-client";
import type {
  Advertisement,
  AppConfig,
  BlogPost,
  Category,
  Contest,
  ContestFilters,
  Country,
  HomePayload,
  Menu,
  Page,
  SitemapEntry,
  SubscriptionPackage,
} from "./types";

/**
 * Server-side data fetching, one function per page section.
 *
 * The `revalidate` value on each call implements the rendering strategy table
 * in plan 5.1 — this is the lever that keeps 80-90% of page views on the CDN
 * and off Laravel entirely. Cache tags let a publish purge one page instead of
 * waiting out its TTL.
 */

/** Shared for everything a signed-out visitor sees. */
export const REVALIDATE = {
  home: 300,
  listing: 300,
  contest: 3600,
  landing: 600,
  content: 3600,
} as const;

export function getHome() {
  return apiData<HomePayload>("/home", {
    revalidate: REVALIDATE.home,
    tags: ["home", "contests"],
  });
}

export function getAppConfig() {
  return apiDataOrNull<AppConfig>("/app-config", {
    revalidate: REVALIDATE.content,
    tags: ["config"],
  });
}

export type ContestQuery = {
  q?: string;
  category_id?: number | string;
  country_id?: number | string;
  free?: boolean;
  paid?: boolean;
  deadline_soon?: boolean;
  page?: number;
  cursor?: string;
  per_page?: number;
};

/**
 * The listing. Page one of an unfiltered listing is identical for everyone and
 * is cached; anything with filters or a cursor is fetched live, because
 * caching the whole filter space would be pointless and unbounded.
 */
export function getContests(query: ContestQuery = {}) {
  const isDefaultView =
    !query.q && !query.cursor && (!query.page || query.page === 1);

  return apiListOrEmpty<Contest>("/contests", {
    query: query as Record<string, string | number | boolean | undefined>,
    ...(isDefaultView
      ? { revalidate: REVALIDATE.listing, tags: ["contests"] }
      : {}),
  });
}

export function getContest(slug: string) {
  return apiData<Contest>(`/contests/${slug}`, {
    revalidate: REVALIDATE.contest,
    tags: ["contests", `contest:${slug}`],
  });
}

export function getContestOrNull(slug: string) {
  return apiDataOrNull<Contest>(`/contests/${slug}`, {
    revalidate: REVALIDATE.contest,
    tags: ["contests", `contest:${slug}`],
  });
}

/**
 * The contests whose deadline is nearest (within 14 days), soonest first.
 * One cached list shared by every contest page's sidebar.
 */
export function getClosingSoon(limit = 10) {
  return apiListOrEmpty<Contest>("/contests", {
    query: { deadline_soon: true, per_page: limit },
    revalidate: REVALIDATE.listing,
    tags: ["contests"],
  });
}

export function getContestFilters() {
  return apiDataOrNull<ContestFilters>("/contests/filters", {
    revalidate: REVALIDATE.listing,
    tags: ["contests", "filters"],
  });
}

export function getCategories(withCounts = false) {
  return apiListOrEmpty<Category>("/categories", {
    query: withCounts ? { with_counts: true } : undefined,
    revalidate: REVALIDATE.landing,
    tags: ["taxonomy"],
  });
}

export function getCountries(withCounts = false) {
  return apiListOrEmpty<Country>("/countries", {
    query: withCounts ? { with_counts: true } : undefined,
    revalidate: REVALIDATE.landing,
    tags: ["taxonomy"],
  });
}

export function getCategoryContests(slug: string, query: ContestQuery = {}) {
  return apiListOrEmpty<Contest>(`/categories/${slug}/contests`, {
    query: query as Record<string, string | number | boolean | undefined>,
    revalidate: REVALIDATE.landing,
    tags: ["contests", `category:${slug}`],
  });
}

export function getCountryContests(slug: string, query: ContestQuery = {}) {
  return apiListOrEmpty<Contest>(`/countries/${slug}/contests`, {
    query: query as Record<string, string | number | boolean | undefined>,
    revalidate: REVALIDATE.landing,
    tags: ["contests", `country:${slug}`],
  });
}

export function getBlogPosts() {
  return apiListOrEmpty<BlogPost>("/blog", {
    revalidate: REVALIDATE.content,
    tags: ["blog"],
  });
}

export function getBlogPost(slug: string) {
  return apiDataOrNull<BlogPost>(`/blog/${slug}`, {
    revalidate: REVALIDATE.content,
    tags: ["blog", `post:${slug}`],
  });
}

export function getPage(slug: string) {
  return apiDataOrNull<Page>(`/pages/${slug}`, {
    revalidate: REVALIDATE.content,
    tags: ["pages", `page:${slug}`],
  });
}

export function getPackages() {
  return apiListOrEmpty<SubscriptionPackage>("/packages", {
    revalidate: REVALIDATE.content,
    tags: ["packages"],
  });
}

/** A missing menu must not take the whole layout down, hence OrNull. */
export function getMenu(location: string) {
  return apiDataOrNull<Menu>(`/menus/${location}`, {
    revalidate: REVALIDATE.content,
    tags: ["menus", `menu:${location}`],
  });
}

/**
 * Sponsor slots are time-windowed, so they are cached for one minute only: a
 * campaign starts or ends at most a minute late. Leaving them uncached would
 * turn every page that shows an ad from static into dynamic rendering.
 */
export function getAdvertisements(placement: string) {
  return apiDataOrNull<Advertisement[]>("/advertisements", {
    query: { placement },
    revalidate: 60,
    tags: ["ads"],
  });
}

export function getSitemapPage(
  type: "contests" | "categories" | "countries" | "blog" | "pages",
  cursor?: string,
) {
  return apiListOrEmpty<SitemapEntry>("/sitemap-feed", {
    query: { type, per_page: 1000, cursor },
    revalidate: REVALIDATE.content,
  });
}
