import { ContestListing } from "@/components/contest/ContestListing";
import { FreeContestsPanel, JournalStrip, TrustBanner } from "@/components/contest/ListingExtras";
import { SponsorSlot } from "@/components/SponsorSlot";
import { getEditorial, pickHero } from "@/lib/editorial";
import { getContestFilters } from "@/lib/queries";
import { getSiteContent } from "@/lib/site-content";

/**
 * Home — identical for every visitor and the highest-traffic page, so it is
 * statically rendered and revalidated every 5 minutes (plan 5.1). Almost all
 * of its traffic is served from the CDN and never reaches Laravel.
 *
 * Laid out as the front page of the board: featured hero, filters (which lead
 * into /contests), the deadlines closing soonest, then the editorial sections.
 */
export const revalidate = 300;

export default async function HomePage() {
  const [editorial, filters, content] = await Promise.all([
    getEditorial(),
    getContestFilters(),
    getSiteContent(),
  ]);

  const total = filters ? filters.fee.free + filters.fee.paid : null;
  // With nothing closing soon, the newest listings stand in so the page is
  // never an empty table.
  const closing = editorial.deadlineSoon.length > 0;
  const contests = closing ? editorial.deadlineSoon : editorial.featured;

  return (
    <>
      <h1 className="sr-only">{content.site_name} — every photography contest worth entering, in one place</h1>

      <ContestListing
        hero={pickHero(editorial.featured, contests)}
        title={closing ? "Closing soon" : "Latest open calls"}
        titleLevel={2}
        description={
          closing
            ? `${contests.length} deadline${contests.length === 1 ? "" : "s"} coming up — don't sleep on these`
            : "Freshly listed competitions from around the world."
        }
        headerLink={{ href: "/contests", label: total !== null ? `View all ${total.toLocaleString()}` : "View all" }}
        contests={contests}
        meta={{}}
        filters={filters}
        filterBasePath="/contests"
        basePath="/"
        searchParams={{}}
        sponsorTop="home_hero"
        sponsorBottom="home_featured"
      >
        <TrustBanner filters={filters} />
        <FreeContestsPanel contests={editorial.free} total={filters?.fee.free ?? null} />
        <SponsorSlot placement="home_sidebar" className="mt-10" />
        <JournalStrip posts={editorial.posts} />
      </ContestListing>
    </>
  );
}
