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
    title: "Photography contests closing soon",
    description:
      "Photography competitions with deadlines in the next two weeks — enter before they close.",
    canonical: "/contests/deadline-soon",
  });
}

export default async function DeadlineSoonPage({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}) {
  const params = await searchParams;
  assertPageInRange(params);

  const [listing, filters] = await Promise.all([
    getContests({ ...toContestQuery(params), deadline_soon: true }),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title="Closing soon"
      description="Deadlines in the next two weeks, soonest first."
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath="/contests/deadline-soon"
      searchParams={params}
    />
  );
}
