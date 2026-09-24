import Image from "next/image";
import Link from "next/link";

import { portraitFallback, squareFallback } from "@/lib/placeholder-images";
import { getSiteContent } from "@/lib/site-content";
import type { BlogPost, Contest, ContestFilters } from "@/lib/types";
import { deadlineLabel, formatDate } from "@/lib/utils";

/** "How we list" strip with the catalogue's real totals. */
export async function TrustBanner({ filters }: { filters: ContestFilters | null }) {
  const content = await getSiteContent();
  const stats = filters
    ? [
        { value: filters.fee.free + filters.fee.paid, label: "open calls" },
        { value: filters.categories.length, label: "categories" },
        { value: filters.countries.length, label: "countries" },
      ]
    : [];

  return (
    <section className="mt-8 flex flex-col gap-5 rounded-2xl border border-border bg-secondary/60 px-5 py-5 sm:px-8 lg:flex-row lg:items-center lg:gap-8">
      <div className="flex items-start gap-5 lg:flex-1 lg:items-center">
        <span aria-hidden className="flex size-10 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
          <svg width="18" height="18" viewBox="0 0 24 24">
            <g fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.4">
              <path d="M12 3v18m7-13l3 8a5 5 0 0 1-6 0zV7" />
              <path d="M3 7h1a17 17 0 0 0 8-2a17 17 0 0 0 8 2h1M5 8l3 8a5 5 0 0 1-6 0zV7m2 14h10" />
            </g>
          </svg>
        </span>
        <div>
          <h2 className="font-headings text-lg font-bold">{content.trust_title}</h2>
          <p className="mt-0.5 text-sm text-muted-foreground">{content.trust_body}</p>
        </div>
      </div>

      {stats.length ? (
        <dl className="flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium whitespace-nowrap">
          {stats.map((stat) => (
            <div key={stat.label} className="flex flex-row-reverse items-baseline gap-1.5">
              <dt className="font-normal text-muted-foreground">{stat.label}</dt>
              <dd className="font-headings text-2xl font-bold">{stat.value.toLocaleString()}</dd>
            </div>
          ))}
        </dl>
      ) : null}

      <Link
        href={content.trust_link_url}
        className="self-start rounded-sm border border-foreground px-5 py-2.5 text-sm font-medium whitespace-nowrap transition hover:bg-foreground hover:text-background lg:self-auto"
      >
        {content.trust_link_label}
      </Link>
    </section>
  );
}

/** The design's "quick wins" panel, filled with free-to-enter contests. */
export async function FreeContestsPanel({ contests, total }: { contests: Contest[]; total: number | null }) {
  if (contests.length === 0) return null;

  const content = await getSiteContent();

  return (
    <section
      aria-labelledby="free-title"
      className="mt-10 flex flex-col gap-8 rounded-2xl bg-ink p-5 text-ink-foreground sm:p-8 lg:flex-row"
    >
      <div className="flex shrink-0 flex-col lg:w-70">
        <p className="text-xs font-medium tracking-[0.24em] text-ink-foreground/60">{content.free_eyebrow}</p>
        <h2 id="free-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
          {content.free_title}
        </h2>
        <p className="mt-3 text-sm leading-relaxed text-ink-foreground/70">{content.free_body}</p>
        <Link
          href="/contests/free"
          className="mt-6 w-fit rounded-sm bg-ink-foreground px-5 py-3 text-sm font-medium text-ink transition hover:opacity-90"
        >
          {content.free_button}
        </Link>
        {total ? (
          <p className="mt-auto flex items-center gap-2 pt-8 text-xs text-ink-foreground/60">
            <svg aria-hidden width="14" height="14" viewBox="0 0 24 24">
              <path
                fill="none"
                stroke="currentColor"
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="3"
                d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z"
              />
            </svg>
            {total.toLocaleString()} free open calls right now
          </p>
        ) : null}
      </div>

      {/* min-w-0: a flex item never shrinks below its content by default, so a
          long prize line would stretch the list past the section instead of
          truncating. */}
      <ol className="flex min-w-0 flex-1 flex-col gap-3">
        {contests.map((contest, index) => (
          <li key={contest.id} className="flex items-center gap-4 rounded-lg bg-background p-3 text-foreground">
            <div className="relative size-18 shrink-0 overflow-hidden rounded-sm bg-secondary">
              <Image src={contest.banner_url ?? squareFallback(index)} alt="" fill sizes="72px" className="object-cover" />
            </div>
            <span aria-hidden className="hidden w-10 font-headings text-2xl text-muted-foreground/60 italic sm:block">
              {String(index + 1).padStart(2, "0")}
            </span>
            <div className="min-w-0 flex-1">
              <h3 className="truncate font-medium">
                <Link href={`/contests/${contest.slug}`} className="hover:underline">
                  {contest.title}
                </Link>
              </h3>
              <p className="truncate text-sm text-muted-foreground">
                {deadlineLabel(contest.deadline)}
                {contest.prize ? ` · ${contest.prize}` : ""}
              </p>
            </div>
            <span className="hidden text-sm text-muted-foreground xl:block">
              {contest.country?.name ?? "Worldwide"}
            </span>
            <Link
              href={`/contests/${contest.slug}`}
              className="hidden rounded-sm bg-accent px-5 py-2.5 text-sm font-medium whitespace-nowrap text-accent-foreground transition hover:brightness-110 sm:block"
            >
              Enter free<span className="sr-only"> {contest.title}</span>
            </Link>
          </li>
        ))}
      </ol>
    </section>
  );
}

/** The design's winners strip, filled with the latest journal posts. */
export async function JournalStrip({ posts }: { posts: BlogPost[] }) {
  if (posts.length === 0) return null;

  const content = await getSiteContent();

  return (
    <section aria-labelledby="journal-title" className="mt-12">
      <div className="mb-6 flex flex-wrap items-baseline justify-between gap-4">
        <div>
          <p className="text-xs font-medium tracking-[0.24em] text-accent">{content.journal_eyebrow}</p>
          <h2 id="journal-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
            {content.journal_title}
          </h2>
          <p className="mt-3 text-sm leading-relaxed text-muted-foreground">{content.journal_body}</p>
        </div>
        <Link href="/blog" className="text-sm font-medium whitespace-nowrap underline underline-offset-4">
          {content.journal_link} →
        </Link>
      </div>

      <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
        {posts.map((post, index) => (
          <div key={post.id} className="group">
            <div className="relative h-75 overflow-hidden rounded-lg bg-secondary">
              <Image
                src={post.featured_image_url ?? portraitFallback(index)}
                alt=""
                fill
                sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw"
                className="object-cover transition duration-500 group-hover:scale-[1.03]"
              />
            </div>
            <h3 className="mt-3 font-headings text-lg leading-tight italic">
              <Link href={`/blog/${post.slug}`} className="hover:underline">
                {post.title}
              </Link>
            </h3>
            {post.published_at ? (
              <p className="mt-1 text-xs text-muted-foreground">{formatDate(post.published_at)}</p>
            ) : null}
          </div>
        ))}
      </div>
    </section>
  );
}
