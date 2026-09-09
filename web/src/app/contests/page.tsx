import type { Metadata } from "next";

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
