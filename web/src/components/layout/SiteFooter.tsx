import Link from "next/link";

import { getMenu } from "@/lib/queries";
import { NewsletterForm } from "./NewsletterForm";

export async function SiteFooter() {
  const menu = await getMenu("footer");

  return (
    <footer className="mt-20 border-t border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900">
      <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 md:grid-cols-3">
        <div>
          <p className="text-base font-semibold text-slate-900 dark:text-slate-50">
            Photo<span className="text-sky-600 dark:text-sky-400">Contests</span>
          </p>
          <p className="mt-3 max-w-xs text-sm text-slate-600 dark:text-slate-400">
            Open photography competitions from around the world, checked and
            listed by our editors.
          </p>
        </div>

        <nav aria-label="Footer" className="text-sm">
          <p className="font-medium text-slate-900 dark:text-slate-100">Explore</p>
          <ul className="mt-3 space-y-2">
            {(menu?.items?.length
              ? menu.items.map((item) => ({ href: item.url, label: item.label }))
              : [
                  { href: "/contests", label: "All contests" },
                  { href: "/contests/free", label: "Free to enter" },
                  { href: "/contests/deadline-soon", label: "Closing soon" },
                  { href: "/pages/about-us", label: "About" },
                  { href: "/pages/privacy-policy", label: "Privacy" },
                ]
            ).map((item) => (
              <li key={item.href + item.label}>
                <Link
                  href={item.href}
                  className="text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                >
                  {item.label}
                </Link>
              </li>
            ))}
          </ul>
        </nav>

        <div>
          <p className="text-sm font-medium text-slate-900 dark:text-slate-100">
            New contests, every week
          </p>
          <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
            A short email when contests worth entering open up.
          </p>
          <NewsletterForm />
        </div>
      </div>

      <div className="border-t border-slate-200 py-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-500">
        © {new Date().getFullYear()} PhotoContests. All rights reserved.
      </div>
    </footer>
  );
}
