import type { Metadata } from "next";

import { ContestListing } from "@/components/contest/ContestListing";
import { getContestFilters, getCountries, getCountryContests } from "@/lib/queries";

export const revalidate = 600;

type SearchParams = Record<string, string | string[] | undefined>;

async function findCountry(slug: string) {
  const { data: countries } = await getCountries();

  return countries.find((country) => country.slug === slug) ?? null;
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const country = await findCountry(slug);
  const name = country?.name ?? slug;

  return {
    title: `Photography contests in ${name}`,
    description: `Open photography competitions in ${name} — deadlines, prizes and entry fees.`,
    alternates: { canonical: `/countries/${slug}` },
  };
}

export default async function CountryPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<SearchParams>;
}) {
  const [{ slug }, query] = await Promise.all([params, searchParams]);

  const [country, listing, filters] = await Promise.all([
    findCountry(slug),
    getCountryContests(slug, {
      page: typeof query.page === "string" ? Number(query.page) : undefined,
    }),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title={`Contests in ${country?.name ?? slug}`}
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath={`/countries/${slug}`}
      searchParams={query}
      showFilters={false}
    />
  );
}
