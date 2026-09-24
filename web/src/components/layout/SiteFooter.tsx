import Link from "next/link";

import { env } from "@/lib/env";
import { getMenu } from "@/lib/queries";
import { NewsletterForm } from "./NewsletterForm";

const CONTEST_LINKS = [
  { href: "/contests", label: "All open calls" },
  { href: "/contests/free", label: "Free to enter" },
  { href: "/contests/paid", label: "Paid contests" },
  { href: "/contests/deadline-soon", label: "Closing soon" },
];

const FALLBACK_SITE_LINKS = [
  { href: "/blog", label: "Journal" },
  { href: "/pricing", label: "Pricing" },
  { href: "/pages/about-us", label: "About" },
  { href: "/submit-contest", label: "Submit a contest" },
];

export async function SiteFooter() {
  const menu = await getMenu("footer");

  const siteLinks = menu?.items?.length
    ? menu.items.map((item) => ({ href: item.url, label: item.label }))
    : FALLBACK_SITE_LINKS;

  return (
    <footer className="mt-14 bg-ink text-ink-foreground">
      <div className="mx-auto grid max-w-360 gap-10 px-4 py-12 sm:px-6 md:grid-cols-12 md:gap-8 lg:px-10">
        <div className="md:col-span-5 lg:col-span-4">
          <p className="font-headings text-3xl leading-tight italic lg:text-4xl">
            Never miss a deadline again.
          </p>
          <NewsletterForm />
          <p className="mt-3 text-xs text-ink-foreground/60">
            New contests worth entering, once a week. No spam.
          </p>
        </div>

        <FooterColumn title="CONTESTS" links={CONTEST_LINKS} className="md:col-span-3 lg:col-span-2 lg:col-start-6" />
        <FooterColumn title="SITE" links={siteLinks} className="md:col-span-3 lg:col-span-2" />

        <aside className="rounded-lg bg-background p-5 text-foreground md:col-span-12 lg:col-span-3">
          <p className="text-xs tracking-widest text-muted-foreground">BEFORE YOU ENTER</p>
          <p className="mt-2 font-headings text-lg leading-snug italic">
            &ldquo;Read the rules and the rights clause before you pay a fee. A good contest never
            takes ownership of your images.&rdquo;
          </p>
          <p className="mt-2 text-sm text-muted-foreground">— The {env.siteName} editors</p>
        </aside>
      </div>

      <div className="border-t border-ink-foreground/15">
        <div className="mx-auto flex max-w-360 flex-col gap-2 px-4 py-4 text-xs text-ink-foreground/60 sm:flex-row sm:justify-between sm:px-6 lg:px-10">
          <span>
            © {new Date().getFullYear()} {env.siteName} Photo Prizes — All rights reserved
          </span>
          <span className="flex gap-2">
            <Link href="/pages/terms-and-conditions" className="hover:text-ink-foreground">
              Terms
            </Link>
            ·
            <Link href="/pages/privacy-policy" className="hover:text-ink-foreground">
              Privacy
            </Link>
            ·
            <Link href="/submit-contest" className="hover:text-ink-foreground">
              List your contest
            </Link>
          </span>
        </div>
      </div>
    </footer>
  );
}

function FooterColumn({
  title,
  links,
  className,
}: {
  title: string;
  links: { href: string; label: string }[];
  className?: string;
}) {
  return (
    <nav aria-label={`Footer ${title.toLowerCase()}`} className={className}>
      <p className="mb-3.5 text-xs font-medium tracking-widest text-ink-foreground/60">{title}</p>
      <ul className="flex flex-col gap-2.5 text-sm">
        {links.map((link) => (
          <li key={link.href + link.label}>
            <Link href={link.href} className="hover:underline">
              {link.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  );
}
