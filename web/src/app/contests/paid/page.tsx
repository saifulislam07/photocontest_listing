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
    title: "Paid photography contests",
    description:
      "Photography competitions with an entry fee — typically larger prize funds and juried selection.",
    canonical: "/contests/paid",
  });
}

export default async function PaidContestsPage({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}) {
  const params = await searchParams;
  assertPageInRange(params);

  const [listing, filters] = await Promise.all([
    getContests({ ...toContestQuery(params), paid: true, free: undefined }),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title="Paid photography contests"
      description="Competitions with an entry fee, usually with larger prizes."
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath="/contests/paid"
      searchParams={params}
    />
  );
}
