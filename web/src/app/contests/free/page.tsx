import type { Metadata } from "next";

import { ContestListing } from "@/components/contest/ContestListing";
import { getContestFilters, getContests } from "@/lib/queries";
import { assertPageInRange, listingMetadata, toContestQuery } from "../page";

export const revalidate = 300;

type SearchParams = Record<string, string | string[] | undefined>;

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}): Promise<Metadata> {
  return listingMetadata(await searchParams, {
    title: "Free photography contests",
    description:
      "Photography competitions with no entry fee — open calls you can enter for free.",
    canonical: "/contests/free",
  });
}

export default async function FreeContestsPage({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}) {
  const params = await searchParams;
  assertPageInRange(params);

  const [listing, filters] = await Promise.all([
    getContests({ ...toContestQuery(params), free: true, paid: undefined }),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title="Free photography contests"
      description="Every open competition you can enter without paying a fee."
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath="/contests/free"
      searchParams={params}
    />
  );
}
