"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

import { cn } from "@/lib/utils";

type NavItem = { label: string; url: string; newTab?: boolean };

/**
 * The active-link underline is the only reason this is a client component:
 * reading the path on the server would make every page dynamic.
 */
function isActive(pathname: string, url: string, exact = false) {
  if (exact || url === "/") return pathname === url;

  return pathname === url || pathname.startsWith(`${url}/`);
}

export function MastheadNav({ items }: { items: NavItem[] }) {
  const pathname = usePathname();

  // Only the most specific match is underlined: on /contests/free both
  // "Contests" and "Free" match by prefix.
  const active = items
    .filter((item) => isActive(pathname, item.url))
    .sort((a, b) => b.url.length - a.url.length)[0];

  return (
    <nav aria-label="Main" className="order-last w-full overflow-x-auto lg:order-none lg:w-auto">
      <ul className="flex items-center gap-6 text-sm font-medium whitespace-nowrap lg:gap-8">
        {items.map((item) => (
          <li key={item.url + item.label}>
            <Link
              href={item.url}
              target={item.newTab ? "_blank" : undefined}
              rel={item.newTab ? "noreferrer" : undefined}
              aria-current={item === active ? "page" : undefined}
              className={cn(
                "decoration-accent decoration-2 underline-offset-8 transition hover:underline",
                item === active && "underline",
              )}
            >
              {item.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}

const SECTIONS: NavItem[] = [
  { label: "All open calls", url: "/contests" },
  { label: "Free to enter", url: "/contests/free" },
  { label: "Paid", url: "/contests/paid" },
];

export function SectionNav({ categories }: { categories: NavItem[] }) {
  const pathname = usePathname();

  return (
    <nav aria-label="Sections" className="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
      <ul className="flex items-center gap-6 py-3 text-sm whitespace-nowrap text-muted-foreground lg:gap-8">
        {[...SECTIONS, ...categories].map((item) => {
          const active = isActive(pathname, item.url, true);

          return (
            <li key={item.url}>
              <Link
                href={item.url}
                aria-current={active ? "page" : undefined}
                className={cn(
                  "border-b-2 pb-0.5 transition hover:text-foreground",
                  active ? "border-foreground font-medium text-foreground" : "border-transparent",
                )}
              >
                {item.label}
              </Link>
            </li>
          );
        })}

        <li className="ml-auto pl-6">
          <Link
            href="/contests/deadline-soon"
            aria-current={pathname === "/contests/deadline-soon" ? "page" : undefined}
            className="font-medium text-accent hover:underline"
          >
            Closing soon →
          </Link>
        </li>
      </ul>
    </nav>
  );
}
