import Link from "next/link";

import { getMenu } from "@/lib/queries";
import type { MenuItem } from "@/lib/types";
import { UserMenu } from "./UserMenu";

/** Shown when no header menu is configured in the CMS. */
const FALLBACK_ITEMS: Pick<MenuItem, "label" | "url">[] = [
  { label: "Contests", url: "/contests" },
  { label: "Free", url: "/contests/free" },
  { label: "Deadline soon", url: "/contests/deadline-soon" },
  { label: "Blog", url: "/blog" },
  { label: "Pricing", url: "/pricing" },
];

export async function SiteHeader() {
  // Deliberately does NOT read the session here. cookies() in a Server
  // Component opts the whole route out of static rendering, and the caching
  // strategy in plan 5.1 depends on these pages staying static. UserMenu
  // resolves the viewer on the client instead.
  const menu = await getMenu("header");

  const items = menu?.items?.length ? menu.items : FALLBACK_ITEMS;

  return (
    <header className="sticky top-0 z-40 border-b border-slate-200 bg-white/85 backdrop-blur dark:border-slate-800 dark:bg-slate-950/85">
      <div className="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4">
        <Link
          href="/"
          className="shrink-0 text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50"
        >
          Photo<span className="text-sky-600 dark:text-sky-400">Contests</span>
        </Link>

        <nav className="hidden flex-1 items-center gap-1 md:flex">
          {items.map((item) => (
            <Link
              key={item.url + item.label}
              href={item.url}
              target={"opens_new_tab" in item && item.opens_new_tab ? "_blank" : undefined}
              rel={"opens_new_tab" in item && item.opens_new_tab ? "noreferrer" : undefined}
              className="rounded-md px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-50"
            >
              {item.label}
            </Link>
          ))}
        </nav>

        <div className="ml-auto flex items-center gap-2">
          <Link
            href="/submit-contest"
            className="hidden rounded-md border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 sm:block dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
          >
            Submit a contest
          </Link>

          <UserMenu />
        </div>
      </div>
    </header>
  );
}
