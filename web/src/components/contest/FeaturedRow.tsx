import Image from "next/image";
import Link from "next/link";

import { squareFallback } from "@/lib/placeholder-images";
import type { Contest } from "@/lib/types";
import { deadlineLabel, formatMoney } from "@/lib/utils";

/**
 * Every contest an editor ticked "Featured on the homepage" for, as a row of
 * cards under the hero. The hero shows only one of them, so without this row
 * the other picks were invisible. The hero's own contest is left out here so
 * it does not appear twice.
 *
 * Swipes sideways on phones and tablets, a four-column grid on desktop.
 */
export function FeaturedRow({ contests, excludeId }: { contests: Contest[]; excludeId?: number }) {
  const picks = contests.filter((contest) => contest.is_featured && contest.id !== excludeId);

  if (picks.length === 0) return null;

  return (
    <section aria-labelledby="featured-row-title" className="mb-10">
      <p className="text-xs font-medium tracking-[0.24em] text-accent">EDITORS&apos; PICKS</p>
      <h2 id="featured-row-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
        Featured contests
      </h2>

      <ul className="mt-6 grid snap-x snap-mandatory auto-cols-[78%] grid-flow-col gap-4 overflow-x-auto pb-2 sm:auto-cols-[45%] lg:grid-flow-row lg:grid-cols-4 lg:overflow-visible lg:pb-0">
        {picks.map((contest, index) => (
          <li key={contest.id} className="snap-start">
            <article className="group relative flex h-full flex-col overflow-hidden rounded-lg border border-border bg-background transition hover:shadow-md">
              <div className="relative aspect-[4/3] w-full overflow-hidden bg-secondary">
                <Image
                  src={contest.banner_url ?? squareFallback(index)}
                  alt=""
                  fill
                  sizes="(max-width: 640px) 78vw, (max-width: 1024px) 45vw, 25vw"
                  className="object-cover transition duration-300 group-hover:scale-[1.03]"
                />
                <span className="absolute top-3 left-3 rounded-sm bg-background/90 px-2 py-1 text-xs font-medium text-foreground">
                  {formatMoney(contest.entry_fee, contest.currency)}
                </span>
              </div>

              <div className="flex flex-1 flex-col gap-1.5 p-4">
                <p className="text-xs text-muted-foreground">
                  {deadlineLabel(contest.deadline)} · {contest.country?.name ?? "Worldwide"}
                </p>
                <h3 className="line-clamp-2 leading-snug font-medium">
                  {/* Stretched link: the whole card is the target, one link in
                      the accessibility tree. */}
                  <Link href={`/contests/${contest.slug}`} className="after:absolute after:inset-0">
                    {contest.title}
                  </Link>
                </h3>
                {contest.prize ? (
                  <p className="line-clamp-1 text-sm text-muted-foreground">{contest.prize}</p>
                ) : null}
              </div>
            </article>
          </li>
        ))}
      </ul>
    </section>
  );
}
