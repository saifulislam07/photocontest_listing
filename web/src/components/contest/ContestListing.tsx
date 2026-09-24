import Link from "next/link";

import type { ApiMeta } from "@/lib/api-client";
import type { Contest, ContestFilters } from "@/lib/types";
import { SponsorSlot, type SponsorPlacement } from "@/components/SponsorSlot";
import { ContestFilterBar } from "./ContestFilterBar";
import { ContestList } from "./ContestListRow";
import { FeaturedHero } from "./FeaturedHero";
import { HeroSlider } from "./HeroSlider";

/**
 * Shared body for every listing view — /contests, its free/paid/closing-soon
 * variants and the category and country landing pages. They differ only in
 * heading, which endpoint filled `contests`, and whether the unfiltered
 * /contests view adds its hero and editorial sections (`children`).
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
  hero,
  slides = [],
  lead,
  headerLink,
  filterBasePath,
  titleLevel = 1,
  sponsorTop = "contests_top",
  sponsorBottom = "contests_sidebar",
  children,
}: {
  title: string;
  description?: string;
  contests: Contest[];
  meta: ApiMeta;
  filters?: ContestFilters | null;
  basePath: string;
  searchParams: Record<string, string | string[] | undefined>;
  showFilters?: boolean;
  hero?: Contest | null;
  /** Contests picked for the hero slider; when present they replace `hero`. */
  slides?: Contest[];
  /** Rendered first in the content column, e.g. the featured row. */
  lead?: React.ReactNode;
  /** Replaces the result count, e.g. "View all 28 →" on the home page. */
  headerLink?: { href: string; label: string };
  filterBasePath?: string;
  titleLevel?: 1 | 2;
  /** Sponsor placements above and below the list; null leaves the slot out. */
  sponsorTop?: SponsorPlacement | null;
  sponsorBottom?: SponsorPlacement | null;
  children?: React.ReactNode;
}) {
  const Title = titleLevel === 1 ? "h1" : "h2";

  return (
    <>
      {slides.length > 1 ? (
        <HeroSlider
          slides={slides.map((contest, index) => ({
            id: contest.id,
            title: contest.title,
            node: (
              <FeaturedHero contest={contest} headingId={`featured-title-${contest.id}`} priority={index === 0} />
            ),
          }))}
        />
      ) : slides.length === 1 ? (
        <FeaturedHero contest={slides[0]} />
      ) : hero ? (
        <FeaturedHero contest={hero} />
      ) : null}

      {showFilters ? <ContestFilterBar filters={filters ?? null} basePath={filterBasePath} /> : null}

      <div className="mx-auto max-w-360 px-4 pt-10 sm:px-6 lg:px-10">
        {lead}

        {sponsorTop ? <SponsorSlot placement={sponsorTop} className="mb-8" /> : null}

        <header className="mb-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
          <div className="flex flex-wrap items-baseline gap-x-4 gap-y-1">
            <Title className="font-headings text-3xl font-bold tracking-tight">{title}</Title>
            {description ? <p className="text-sm text-muted-foreground">{description}</p> : null}
          </div>
          {headerLink ? (
            <Link href={headerLink.href} className="flex items-center gap-1.5 text-sm font-medium hover:underline">
              {headerLink.label}
              <svg aria-hidden width="16" height="16" viewBox="0 0 24 24">
                <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" d="M5 12h14m-7-7l7 7l-7 7" />
              </svg>
            </Link>
          ) : typeof meta.total === "number" ? (
            <p className="text-sm font-medium">
              {meta.total.toLocaleString()} contest{meta.total === 1 ? "" : "s"}
            </p>
          ) : null}
        </header>

        <ContestList contests={contests} />

        <Pagination meta={meta} basePath={basePath} searchParams={searchParams} />

        {sponsorBottom ? <SponsorSlot placement={sponsorBottom} className="mt-8" /> : null}

        {children}
      </div>
    </>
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

  const linkClass =
    "rounded-sm border border-foreground px-5 py-2.5 text-sm font-medium transition hover:bg-foreground hover:text-background";

  return (
    <nav aria-label="Pagination" className="flex items-center justify-between gap-4 pt-6">
      {current > 1 ? (
        <Link href={hrefFor(current - 1)} rel="prev" className={linkClass}>
          ← Previous
        </Link>
      ) : (
        <span />
      )}

      <span className="font-headings text-sm text-muted-foreground italic">
        Page {current} of {last}
      </span>

      {current < last ? (
        <Link href={hrefFor(current + 1)} rel="next" className={linkClass}>
          Next →
        </Link>
      ) : (
        <span />
      )}
    </nav>
  );
}
