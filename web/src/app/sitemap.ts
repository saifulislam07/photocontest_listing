import type { MetadataRoute } from "next";

import { env } from "@/lib/env";
import { getSitemapPage } from "@/lib/queries";
import type { SitemapEntry } from "@/lib/types";

/**
 * Sitemap, built from the cursor-paged feed (plan 3.2, 8.3).
 *
 * A catalogue this size cannot be fetched in one request, and the feed never
 * runs a COUNT. The cap below keeps a single sitemap response bounded; past
 * that, split into a sitemap index with generateSitemaps().
 */
export const revalidate = 21600;

const MAX_URLS_PER_TYPE = 10_000;
const PAGE_SIZE = 1000;

async function collect(
  type: "contests" | "categories" | "countries" | "blog" | "pages",
): Promise<SitemapEntry[]> {
  const entries: SitemapEntry[] = [];
  let cursor: string | undefined;

  while (entries.length < MAX_URLS_PER_TYPE) {
    const { data, meta } = await getSitemapPage(type, cursor);

    entries.push(...data);

    // has_more plus a cursor is the only reliable "keep going" signal here;
    // there is no page count to loop over.
    if (!meta.next_cursor || data.length < PAGE_SIZE) break;

    cursor = meta.next_cursor;
  }

  return entries;
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const staticRoutes: MetadataRoute.Sitemap = [
    { url: env.siteUrl, changeFrequency: "daily", priority: 1 },
    { url: `${env.siteUrl}/contests`, changeFrequency: "daily", priority: 0.9 },
    { url: `${env.siteUrl}/contests/free`, changeFrequency: "daily", priority: 0.8 },
    { url: `${env.siteUrl}/contests/paid`, changeFrequency: "daily", priority: 0.7 },
    { url: `${env.siteUrl}/contests/deadline-soon`, changeFrequency: "daily", priority: 0.8 },
    { url: `${env.siteUrl}/blog`, changeFrequency: "weekly", priority: 0.6 },
    { url: `${env.siteUrl}/pricing`, changeFrequency: "monthly", priority: 0.5 },
    { url: `${env.siteUrl}/submit-contest`, changeFrequency: "monthly", priority: 0.4 },
  ];

  try {
    const [contests, categories, countries, posts, pages] = await Promise.all([
      collect("contests"),
      collect("categories"),
      collect("countries"),
      collect("blog"),
      collect("pages"),
    ]);

    const entry = (prefix: string, item: SitemapEntry, priority: number) => ({
      url: `${env.siteUrl}${prefix}/${item.slug}`,
      lastModified: item.updated_at ? new Date(item.updated_at) : undefined,
      priority,
    });

    return [
      ...staticRoutes,
      ...contests.map((item) => entry("/contests", item, 0.8)),
      ...categories.map((item) => entry("/categories", item, 0.7)),
      ...countries.map((item) => entry("/countries", item, 0.6)),
      ...posts.map((item) => entry("/blog", item, 0.5)),
      ...pages.map((item) => entry("/pages", item, 0.4)),
    ];
  } catch {
    // A sitemap missing its dynamic half beats a 500 that tells crawlers the
    // sitemap is broken.
    return staticRoutes;
  }
}
