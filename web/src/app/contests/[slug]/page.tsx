import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";

import { ClosingSoon } from "@/components/contest/ClosingSoon";
import { UnlockLink } from "@/components/contest/UnlockLink";
import { SponsorSlot } from "@/components/SponsorSlot";
import { env } from "@/lib/env";
import { getContestOrNull } from "@/lib/queries";
import type { Contest } from "@/lib/types";
import { excerpt, formatDate, formatMoney } from "@/lib/utils";

/**
 * Contest detail — the SEO surface of the whole product.
 *
 * Cached for an hour and purged on demand when an editor publishes or edits
 * (plan 5.1, /api/revalidate). With half a million of these, pre-rendering
 * them all at build time is not an option, so they are generated on first
 * request and then served from the CDN.
 */
export const revalidate = 3600;
export const dynamicParams = true;

/** Nothing is pre-built; pages are generated on demand and then cached. */
export function generateStaticParams() {
  return [];
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const contest = await getContestOrNull(slug);

  if (!contest) {
    return { title: "Contest not found", robots: { index: false, follow: false } };
  }

  const description =
    excerpt(contest.description, 155) ||
    `${contest.title} — deadline ${formatDate(contest.deadline)}.`;

  return {
    title: contest.title,
    description,
    alternates: { canonical: `/contests/${contest.slug}` },
    openGraph: {
      type: "article",
      title: contest.title,
      description,
      url: `${env.siteUrl}/contests/${contest.slug}`,
      // `images` is deliberately omitted: opengraph-image.tsx in this folder
      // generates the card, and setting images here would override it with a
      // banner that most contests do not have.
    },
  };
}

export default async function ContestDetailPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const contest = await getContestOrNull(slug);

  if (!contest) notFound();

  return (
    <div className="mx-auto max-w-6xl px-4 py-12">
      <script
        type="application/ld+json"
        // Event schema is what puts these pages in Google's rich results.
        dangerouslySetInnerHTML={{ __html: JSON.stringify(buildEventSchema(contest)) }}
      />

      <nav aria-label="Breadcrumb" className="mb-6 text-sm text-slate-500 dark:text-slate-400">
        <Link href="/contests" className="hover:text-slate-900 dark:hover:text-slate-100">
          Contests
        </Link>
        {contest.category ? (
          <>
            <span className="mx-2" aria-hidden>
              /
            </span>
            <Link
              href={`/categories/${contest.category.slug}`}
              className="hover:text-slate-900 dark:hover:text-slate-100"
            >
              {contest.category.name}
            </Link>
          </>
        ) : null}
      </nav>

      {/* Phones read top to bottom: title, then the facts and the submit
          button, then the long brief, then Closing soon. Desktop keeps the
          facts in the right-hand column beside the brief. */}
      <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_320px] lg:grid-rows-[auto_1fr] lg:gap-x-10 lg:gap-y-0">
        <header className="lg:col-start-1 lg:row-start-1">
          {contest.banner_url ? (
            <div className="relative mb-8 aspect-[21/9] w-full overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
              <Image
                src={contest.banner_url}
                alt=""
                fill
                priority
                sizes="(max-width: 1024px) 100vw, 66vw"
                className="object-cover"
              />
            </div>
          ) : null}

          <h1 className="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-50">
            {contest.title}
          </h1>

          {contest.organizer ? (
            <p className="mt-2 text-slate-600 dark:text-slate-400">
              Organised by {contest.organizer}
            </p>
          ) : null}
        </header>

        {/* Not sticky: with the Closing soon list it is taller than the
            screen, and a sticky column that tall cuts off its own bottom. */}
        <aside className="space-y-5 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start">
          <dl className="rounded-xl border border-slate-200 bg-white p-5 text-sm dark:border-slate-800 dark:bg-slate-900">
            <Fact label="Deadline" value={formatDate(contest.deadline)} />
            <Fact label="Entry fee" value={formatMoney(contest.entry_fee, contest.currency)} />
            {contest.prize ? <Fact label="Prize" value={contest.prize} /> : null}
            {contest.category ? <Fact label="Category" value={contest.category.name} /> : null}
            {contest.country ? <Fact label="Country" value={contest.country.name} /> : null}
          </dl>

          {/* Session and quota are resolved inside this client component, so
              the page around it stays static and CDN-cacheable. */}
          <UnlockLink slug={contest.slug} />

          <SponsorSlot placement="contest_detail_sidebar" layout="stack" />

          <div className="hidden lg:block">
            <ClosingSoon excludeSlug={contest.slug} headingId="closing-soon-aside" />
          </div>
        </aside>

        <article className="lg:col-start-1 lg:row-start-2">
          {contest.description ? (
            <Prose title="About this contest" body={contest.description} />
          ) : null}
          {contest.eligibility ? (
            <Prose title="Eligibility" body={contest.eligibility} />
          ) : null}
          {contest.rules ? <Prose title="Rules and rights" body={contest.rules} /> : null}

          {contest.tags?.length ? (
            <section className="mt-8">
              <h2 className="text-xl font-semibold text-slate-900 dark:text-slate-50">Themes</h2>
              <ul className="mt-3 flex flex-wrap gap-2">
                {contest.tags.map((tag) => (
                  <li
                    key={tag.id}
                    className="rounded-full border border-slate-200 px-3 py-1 text-sm text-slate-700 dark:border-slate-700 dark:text-slate-300"
                  >
                    {tag.name}
                  </li>
                ))}
              </ul>
            </section>
          ) : null}
        </article>

        {/* The same list after the brief on phones (one cached request). */}
        <div className="lg:hidden">
          <ClosingSoon excludeSlug={contest.slug} headingId="closing-soon-bottom" />
        </div>
      </div>
    </div>
  );
}

function Fact({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex justify-between gap-4 border-b border-slate-100 py-2.5 last:border-0 dark:border-slate-800">
      <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
      <dd className="text-right font-medium text-slate-900 dark:text-slate-100">{value}</dd>
    </div>
  );
}

function Prose({ title, body }: { title: string; body: string }) {
  return (
    <section className="mt-8">
      <h2 className="text-xl font-semibold text-slate-900 dark:text-slate-50">{title}</h2>
      <div className="mt-3 space-y-3 text-slate-700 dark:text-slate-300">
        {body
          .split(/\n{2,}/)
          .filter(Boolean)
          .map((paragraph, index) => (
            <p key={index} className="whitespace-pre-line leading-relaxed">
              {paragraph}
            </p>
          ))}
      </div>
    </section>
  );
}

/**
 * schema.org Event. The submission URL is deliberately absent — it is the
 * thing behind the paywall, and putting it here would publish it to crawlers.
 */
function buildEventSchema(contest: Contest) {
  return {
    "@context": "https://schema.org",
    "@type": "Event",
    name: contest.title,
    description: excerpt(contest.description, 300) || contest.title,
    url: `${env.siteUrl}/contests/${contest.slug}`,
    ...(contest.banner_url ? { image: [contest.banner_url] } : {}),
    ...(contest.deadline ? { endDate: contest.deadline } : {}),
    eventAttendanceMode: "https://schema.org/OnlineEventAttendanceMode",
    eventStatus: "https://schema.org/EventScheduled",
    location: {
      "@type": "VirtualLocation",
      url: `${env.siteUrl}/contests/${contest.slug}`,
    },
    ...(contest.organizer
      ? { organizer: { "@type": "Organization", name: contest.organizer } }
      : {}),
    offers: {
      "@type": "Offer",
      price: contest.entry_fee,
      priceCurrency: contest.currency,
      availability: "https://schema.org/InStock",
      url: `${env.siteUrl}/contests/${contest.slug}`,
    },
  };
}
