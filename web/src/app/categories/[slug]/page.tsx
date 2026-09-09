import type { Metadata } from "next";

import { ContestListing } from "@/components/contest/ContestListing";
import { getCategories, getCategoryContests, getContestFilters } from "@/lib/queries";

/** SEO landing page — category pages are a large share of organic entry. */
export const revalidate = 600;

type SearchParams = Record<string, string | string[] | undefined>;

async function findCategory(slug: string) {
  const { data: categories } = await getCategories();

  return categories.find((category) => category.slug === slug) ?? null;
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const category = await findCategory(slug);
  const name = category?.name ?? slug;

  return {
    title: `${name} photography contests`,
    description:
      category?.description ??
      `Open ${name.toLowerCase()} photography competitions with deadlines, prizes and entry fees.`,
    alternates: { canonical: `/categories/${slug}` },
  };
}

export default async function CategoryPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string }>;
  searchParams: Promise<SearchParams>;
}) {
  const [{ slug }, query] = await Promise.all([params, searchParams]);

  const [category, listing, filters] = await Promise.all([
    findCategory(slug),
    getCategoryContests(slug, {
      page: typeof query.page === "string" ? Number(query.page) : undefined,
    }),
    getContestFilters(),
  ]);

  return (
    <ContestListing
      title={`${category?.name ?? slug} contests`}
      description={category?.description ?? undefined}
      contests={listing.data}
      meta={listing.meta}
      filters={filters}
      basePath={`/categories/${slug}`}
      searchParams={query}
      showFilters={false}
    />
  );
}
