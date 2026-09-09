import Link from "next/link";

import type { ApiMeta } from "@/lib/api-client";
import type { Contest, ContestFilters } from "@/lib/types";
import { ContestCardGrid } from "./ContestCard";
import { ContestFilterBar } from "./ContestFilterBar";

/**
 * Shared body for every listing view — /contests, its free/paid/closing-soon
 * variants and the category and country landing pages. They differ only in
 * heading and which endpoint filled `contests`.
 */
export function ContestListing({
  title,
  description,
  contests,
  meta,
  filters,
  basePath,
  searchParams,
  showFilters = true,
}: {
  title: string;
  description?: string;
  contests: Contest[];
  meta: ApiMeta;
  filters?: ContestFilters | null;
  basePath: string;
  searchParams: Record<string, string | string[] | undefined>;
  showFilters?: boolean;
}) {
  return (
    <div className="mx-auto max-w-6xl space-y-8 px-4 py-12">
      <header>
        <h1 className="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
          {title}
        </h1>
        {description ? (
          <p className="mt-2 max-w-2xl text-slate-600 dark:text-slate-400">{description}</p>
        ) : null}
        {typeof meta.total === "number" ? (
          <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
            {meta.total.toLocaleString()} contest{meta.total === 1 ? "" : "s"}
          </p>
        ) : null}
      </header>

      {showFilters ? <ContestFilterBar filters={filters ?? null} /> : null}

      <ContestCardGrid contests={contests} />

      <Pagination meta={meta} basePath={basePath} searchParams={searchParams} />
    </div>
  );
}

/**
 * Offset paging with real <a> links, so crawlers can walk the whole catalogue
 * and each page has its own URL. Infinite scroll is layered on top of this for
 * humans; it is not a replacement for crawlable pagination.
 */
function Pagination({
  meta,
  basePath,
  searchParams,
}: {
  meta: ApiMeta;
  basePath: string;
  searchParams: Record<string, string | string[] | undefined>;
}) {
  const current = meta.current_page ?? 1;
  const last = meta.last_page ?? 1;

  if (last <= 1) return null;

  const hrefFor = (page: number) => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(searchParams)) {
      if (typeof value === "string" && value !== "" && key !== "page") {
        params.set(key, value);
      }
    }

    if (page > 1) params.set("page", String(page));

    const query = params.toString();

    return query ? `${basePath}?${query}` : basePath;
  };

  return (
    <nav aria-label="Pagination" className="flex items-center justify-between gap-4 pt-4">
      {current > 1 ? (
        <Link
          href={hrefFor(current - 1)}
          rel="prev"
          className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
        >
          ← Previous
        </Link>
      ) : (
        <span />
      )}

      <span className="text-sm text-slate-500 dark:text-slate-400">
        Page {current} of {last}
      </span>

      {current < last ? (
        <Link
          href={hrefFor(current + 1)}
          rel="next"
          className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
        >
          Next →
        </Link>
      ) : (
        <span />
      )}
    </nav>
  );
}
