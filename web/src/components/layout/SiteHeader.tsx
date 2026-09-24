import Link from "next/link";

import { getContestFilters, getMenu } from "@/lib/queries";
import { getSiteContent } from "@/lib/site-content";
import type { MenuItem } from "@/lib/types";
import { MastheadNav, SectionNav } from "./MastheadNav";
import { UserMenu } from "./UserMenu";

/** Shown when no header menu is configured in the CMS. */
const FALLBACK_ITEMS: Pick<MenuItem, "label" | "url">[] = [
  { label: "Contests", url: "/contests" },
  { label: "Free", url: "/contests/free" },
  { label: "Deadline soon", url: "/contests/deadline-soon" },
  { label: "Blog", url: "/blog" },
  { label: "Pricing", url: "/pricing" },
];

const SEASONS = ["Winter", "Winter", "Spring", "Spring", "Spring", "Summer", "Summer", "Summer", "Autumn", "Autumn", "Autumn", "Winter"];

export async function SiteHeader() {
  // Deliberately does NOT read the session here. cookies() in a Server
  // Component opts the whole route out of static rendering, and the caching
  // strategy in plan 5.1 depends on these pages staying static. UserMenu
  // resolves the viewer on the client instead.
  const [menu, filters, content] = await Promise.all([
    getMenu("header"),
    getContestFilters(),
    getSiteContent(),
  ]);

  const items = (menu?.items?.length ? menu.items : FALLBACK_ITEMS).map((item) => ({
    label: item.label,
    url: item.url,
    newTab: "opens_new_tab" in item && Boolean(item.opens_new_tab),
  }));

  const openCalls = filters ? filters.fee.free + filters.fee.paid : null;
  const now = new Date();
  const brand = content.site_name;

  return (
    <header className="border-b border-border bg-background">
      <div className="mx-auto max-w-360 px-4 pt-4 sm:px-6 lg:px-10">
        <div className="flex items-center justify-between gap-4 text-xs tracking-wide text-muted-foreground">
          <p>
            {content.masthead_note ?? `${SEASONS[now.getMonth()]} Awards Season — ${now.getFullYear()}`}
          </p>
          {filters ? (
            <p className="hidden gap-6 sm:flex">
              {openCalls !== null ? <span>Open calls: {openCalls.toLocaleString()}</span> : null}
              {filters.deadline.within_7_days > 0 ? (
                <span className="font-medium text-accent">
                  {filters.deadline.within_7_days.toLocaleString()} closing this week
                </span>
              ) : null}
            </p>
          ) : null}
        </div>

        <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-4 border-b border-foreground py-5">
          <Link href="/" className="flex items-center gap-3">
            <span
              aria-hidden
              className="flex size-10 items-center justify-center rounded-xs bg-foreground font-headings text-2xl text-background"
            >
              {brand.slice(0, 1).toUpperCase()}
            </span>
            <span>
              <span className="block font-headings text-2xl leading-none font-bold tracking-tight uppercase sm:text-3xl">
                {brand}
              </span>
              <span className="block text-xs font-medium tracking-[0.32em] text-muted-foreground">
                {content.brand_tagline}
              </span>
            </span>
          </Link>

          <MastheadNav items={items} />

          <div className="flex w-full items-center gap-3 sm:w-auto">
            <form action="/contests" role="search" className="relative min-w-0 flex-1 sm:w-56 sm:flex-none">
              <label htmlFor="site-search" className="sr-only">
                Search the site
              </label>
              <input
                id="site-search"
                name="q"
                type="search"
                placeholder="Search contests…"
                className="w-full rounded-sm border border-border bg-input py-2.5 pr-9 pl-4 text-sm text-foreground placeholder:text-muted-foreground focus:border-foreground focus:outline-none"
              />
              <span aria-hidden className="pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-base leading-none text-muted-foreground">
                ⌕
              </span>
            </form>

            <Link
              href="/submit-contest"
              className="hidden shrink-0 rounded-sm bg-foreground px-5 py-2.5 text-sm font-medium text-background transition hover:opacity-85 md:block"
            >
              Submit a contest
            </Link>

            <UserMenu />
          </div>
        </div>

        <SectionNav
          categories={(filters?.categories ?? [])
            .slice().sort((a, b) => b.count - a.count)
            .slice(0, 3)
            .map((category) => ({ label: category.name, url: `/categories/${category.slug}` }))}
        />
      </div>
    </header>
  );
}
