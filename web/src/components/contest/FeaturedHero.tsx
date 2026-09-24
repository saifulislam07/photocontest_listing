import Image from "next/image";
import Link from "next/link";

import { HERO_FALLBACK } from "@/lib/placeholder-images";
import type { Contest } from "@/lib/types";
import { daysUntil, excerpt, formatMoneyShort } from "@/lib/utils";
import { Countdown } from "./Countdown";

/**
 * Full-bleed feature for the contest at the top of the listing. Also one
 * slide of HeroSlider, which passes a unique `headingId` per slide and lets
 * only the first image load eagerly.
 */
export function FeaturedHero({
  contest,
  headingId = "featured-title",
  priority = true,
}: {
  contest: Contest;
  headingId?: string;
  priority?: boolean;
}) {
  const days = daysUntil(contest.deadline);
  const open = days === null || days >= 0;
  const href = `/contests/${contest.slug}`;
  const summary = excerpt(contest.description, 140);

  const stats: { label: string; value: React.ReactNode }[] = [
    ...(contest.deadline && open
      ? [{ label: "days · hrs · min left", value: <Countdown deadline={contest.deadline} /> }]
      : []),
    { label: "entry fee", value: formatMoneyShort(contest.entry_fee, contest.currency) },
    ...(contest.country ? [{ label: "country", value: contest.country.name }] : []),
  ];

  return (
    <section aria-labelledby={headingId} className="relative isolate w-full overflow-hidden bg-ink">
      <Image
        src={contest.banner_url ?? HERO_FALLBACK}
        alt=""
        fill
        priority={priority}
        sizes="100vw"
        className="-z-20 object-cover"
      />
      <div aria-hidden className="absolute inset-0 -z-10 bg-ink/60" />

      <p className="absolute top-6 right-4 rounded-xs bg-background/90 px-3 py-1.5 text-xs font-medium text-foreground sm:right-6 lg:right-10">
        No. {String(contest.id).padStart(3, "0")} — {open ? "Open for entry" : "Closed"}
      </p>

      <div className="mx-auto flex min-h-[520px] max-w-360 items-end px-4 pt-24 pb-12 sm:px-6 lg:min-h-[600px] lg:px-10">
        <div className="flex w-full flex-col gap-10 lg:flex-row lg:items-end lg:justify-between lg:gap-12">
          <div className="max-w-[680px]">
            <p className="inline-block rounded-xs bg-accent px-3 py-1 text-xs font-medium tracking-wide text-accent-foreground uppercase">
              Featured {contest.category?.name ?? "contest"}
            </p>
            <h2
              id={headingId}
              className="mt-5 font-headings text-4xl leading-[1.02] font-bold tracking-tight text-accent-foreground sm:text-5xl lg:text-[76px]"
            >
              {contest.title}
            </h2>
            {contest.prize || summary ? (
              <p className="mt-4 text-lg leading-relaxed text-accent-foreground/75">
                {contest.prize ? `${contest.prize}${contest.organizer ? ` — ${contest.organizer}` : ""}` : summary}
              </p>
            ) : null}

            <div className="mt-7 flex flex-wrap items-center gap-4 sm:gap-5">
              <Link
                href={href}
                className="rounded-sm bg-accent-foreground px-7 py-3.5 text-sm font-medium text-[#191510] transition hover:opacity-90"
              >
                Enter now — {formatMoneyShort(contest.entry_fee, contest.currency)}
              </Link>
              <Link
                href={href}
                className="rounded-sm border border-accent-foreground/50 px-7 py-3.5 text-sm font-medium text-accent-foreground transition hover:border-accent-foreground"
              >
                Read the brief
              </Link>
            </div>
          </div>

          <dl className="flex flex-wrap gap-x-6 gap-y-4 pb-1 text-accent-foreground sm:gap-x-10">
            {stats.map((stat, index) => (
              <div key={stat.label} className="flex gap-6 sm:gap-10">
                {index > 0 ? <div aria-hidden className="w-px bg-accent-foreground/20" /> : null}
                <div className="flex flex-col-reverse lg:text-right">
                  <dt className="mt-1 text-sm text-accent-foreground/65">{stat.label}</dt>
                  <dd className="font-headings text-2xl font-bold sm:text-4xl">{stat.value}</dd>
                </div>
              </div>
            ))}
          </dl>
        </div>
      </div>
    </section>
  );
}
