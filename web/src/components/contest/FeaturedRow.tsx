import Image from "next/image";
import Link from "next/link";

import { squareFallback } from "@/lib/placeholder-images";
import type { Contest } from "@/lib/types";
import { deadlineLabel, formatMoney } from "@/lib/utils";

/** Two rows of six on desktop. */
const MAX_CARDS = 12;

/**
 * Every contest an editor ticked "Featured on the homepage" for, as compact
 * cards under the hero: six to a row and at most two rows on desktop, four to
 * a row on tablets, a sideways swipe on phones. The hero's own contest is left
 * out so it does not appear twice.
 */
export function FeaturedRow({ contests, excludeId }: { contests: Contest[]; excludeId?: number }) {
  const picks = contests
    .filter((contest) => contest.is_featured && contest.id !== excludeId)
    .slice(0, MAX_CARDS);

  if (picks.length === 0) return null;

  return (
    <section aria-labelledby="featured-row-title" className="mb-10">
      <p className="text-xs font-medium tracking-[0.24em] text-accent">EDITORS&apos; PICKS</p>
      <h2 id="featured-row-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
        Featured contests
      </h2>

      <ul className="mt-5 grid snap-x snap-mandatory auto-cols-[42%] grid-flow-col gap-3 overflow-x-auto pb-2 sm:grid-flow-row sm:grid-cols-4 sm:overflow-visible sm:pb-0 lg:grid-cols-6">
        {picks.map((contest, index) => (
          <li key={contest.id} className="snap-start">
            <article className="group relative flex h-full flex-col overflow-hidden rounded-md border border-border bg-background transition hover:shadow-md">
              <div className="relative aspect-[4/3] w-full overflow-hidden bg-secondary">
                <Image
                  src={contest.banner_url ?? squareFallback(index)}
                  alt=""
                  fill
                  sizes="(max-width: 640px) 42vw, (max-width: 1024px) 25vw, 16vw"
                  className="object-cover transition duration-300 group-hover:scale-[1.03]"
                />
                <span className="absolute top-2 left-2 rounded-xs bg-background/90 px-1.5 py-0.5 text-[11px] font-medium text-foreground">
                  {formatMoney(contest.entry_fee, contest.currency)}
                </span>
              </div>

              <div className="flex flex-1 flex-col gap-1 p-2.5">
                <h3 className="line-clamp-2 text-sm leading-snug font-medium">
                  {/* Stretched link: the whole card is the target, one link in
                      the accessibility tree. */}
                  <Link href={`/contests/${contest.slug}`} className="after:absolute after:inset-0">
                    {contest.title}
                  </Link>
                </h3>
                <p className="mt-auto text-[11px] text-muted-foreground">{deadlineLabel(contest.deadline)}</p>
              </div>
            </article>
          </li>
        ))}
      </ul>
    </section>
  );
}
