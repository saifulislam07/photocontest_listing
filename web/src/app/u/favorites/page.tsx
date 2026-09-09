import type { Metadata } from "next";
import Link from "next/link";

import { RemoveFavoriteButton } from "@/components/account/RemoveFavoriteButton";
import { ContestCard } from "@/components/contest/ContestCard";
import { getFavorites, requireToken } from "@/lib/account";

export const metadata: Metadata = { title: "Saved contests" };

type SearchParams = Record<string, string | string[] | undefined>;

export default async function FavoritesPage({
  searchParams,
}: {
  searchParams: Promise<SearchParams>;
}) {
  const [token, params] = await Promise.all([
    requireToken("/u/favorites"),
    searchParams,
  ]);

  const page = typeof params.page === "string" ? Number(params.page) : 1;
  const { data: contests, meta } = await getFavorites(token, page);

  return (
    <div className="space-y-8">
      <header>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
          Saved contests
        </h1>
        {typeof meta.total === "number" ? (
          <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
            {meta.total} saved
          </p>
        ) : null}
      </header>

      {contests.length === 0 ? (
        <div className="rounded-xl border border-dashed border-slate-300 p-12 text-center dark:border-slate-700">
          <p className="text-slate-600 dark:text-slate-400">
            You haven&apos;t saved any contests yet.
          </p>
          <Link
            href="/contests"
            className="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-sky-500 dark:hover:bg-sky-400"
          >
            Browse contests
          </Link>
        </div>
      ) : (
        <div className="grid gap-5 sm:grid-cols-2">
          {contests.map((contest) => (
            <div key={contest.id}>
              <ContestCard contest={contest} />
              {/* Outside the card: the card's stretched link covers its whole
                  area, so a button inside it would be unclickable. */}
              <RemoveFavoriteButton slug={contest.slug} title={contest.title} />
            </div>
          ))}
        </div>
      )}

      {(meta.last_page ?? 1) > 1 ? (
        <nav aria-label="Pagination" className="flex items-center justify-between pt-4">
          {page > 1 ? (
            <Link
              href={`/u/favorites?page=${page - 1}`}
              className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium dark:border-slate-700"
            >
              ← Previous
            </Link>
          ) : (
            <span />
          )}

          <span className="text-sm text-slate-500 dark:text-slate-400">
            Page {page} of {meta.last_page}
          </span>

          {page < (meta.last_page ?? 1) ? (
            <Link
              href={`/u/favorites?page=${page + 1}`}
              className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium dark:border-slate-700"
            >
              Next →
            </Link>
          ) : (
            <span />
          )}
        </nav>
      ) : null}
    </div>
  );
}
