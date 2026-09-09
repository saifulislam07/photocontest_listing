import type { Metadata } from "next";
import { notFound } from "next/navigation";

import { ContestListing } from "@/components/contest/ContestListing";
import { getContestFilters, getContests, type ContestQuery } from "@/lib/queries";

/**
 * Listing. Page one unfiltered is cached and CDN-served; a filtered view is
 * fetched live (plan 5.1) — caching the whole filter space would be unbounded
 * and would hit almost nothing twice.
 */
export const revalidate = 300;

export const metadata: Metadata = {
  title: "All photography contests",
  description:
    "Browse every open photography competition: filter by category, country and entry fee, sorted by newest first.",
  alternates: { canonical: "/contests" },
};

type SearchParams = Record<string, string | string[] | undefined>;

/**
 * The API refuses offset pages past this point, because a deep page makes
 * MySQL skip hundreds of thousands of rows. Enforcing it here too means a
 * crawler walking to page 50,000 gets an honest 404 instead of an empty 200 —
 * a soft 404 — and the request never reaches Laravel at all.
 */
export const MAX_PAGE = 1000;

export function assertPageInRange(params: SearchParams): void {
  const raw = typeof params.page === "string" ? Number(params.page) : 1;

  if (!Number.isFinite(raw) || raw < 1 || raw > MAX_PAGE) {
    notFound();
  }
}

/** Turns URL params into an API query, ignoring anything unrecognised. */
export function toContestQuery(params: SearchParams): ContestQuery {
  const single = (key: string) => {
    const value = params[key];

    return typeof value === "string" && value !== "" ? value : undefined;
  };

  const fee = single("fee");

  return {
    q: single("q"),
    category_id: single("category_id"),
    country_id: single("country_id"),
    free: fee === "free" ? true : undefined,
    paid: fee === "paid" ? true : undefined,
    page: single("page") ? Number(single("page")) : undefined,
    cursor: single("cursor"),
  };
}

export default async function ContestsPage({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}) {
  const params = await searchParams;
  assertPageInRange(params);

  const [listing, filters] = await Promise.all([
    getContests(toContestQuery(params)),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title={params.q ? `Search: ${params.q}` : "All photography contests"}
      description="Open competitions from around the world, newest first."
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath="/contests"
      searchParams={params}
    />
  );
}
