import Image from "next/image";
import Link from "next/link";

import type { Contest } from "@/lib/types";
import { cn, daysUntil, deadlineLabel, excerpt, formatMoney } from "@/lib/utils";

export function ContestCard({ contest }: { contest: Contest }) {
  const days = daysUntil(contest.deadline);
  const closingSoon = days !== null && days >= 0 && days <= 7;
  const closed = days !== null && days < 0;

  return (
    <article className="group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white transition hover:border-slate-300 hover:shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700">
      <div className="relative aspect-[16/9] w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
        {contest.banner_url ? (
          <Image
            src={contest.banner_url}
            alt=""
            fill
            sizes="(max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw"
            className="object-cover transition duration-300 group-hover:scale-[1.02]"
          />
        ) : (
          <div className="flex h-full items-center justify-center text-sm text-slate-400">
            {contest.category?.name ?? "Photography"}
          </div>
        )}

        <span
          className={cn(
            "absolute left-3 top-3 rounded-full px-2.5 py-1 text-xs font-medium",
            contest.is_free
              ? "bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100"
              : "bg-amber-100 text-amber-900 dark:bg-amber-900 dark:text-amber-100",
          )}
        >
          {formatMoney(contest.entry_fee, contest.currency)}
        </span>
      </div>

      <div className="flex flex-1 flex-col gap-3 p-4">
        <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
          {contest.category ? <span>{contest.category.name}</span> : null}
          {contest.category && contest.country ? <span aria-hidden>·</span> : null}
          {contest.country ? <span>{contest.country.name}</span> : null}
        </div>

        <h3 className="text-base font-semibold leading-snug text-slate-900 dark:text-slate-50">
          {/* Stretched link: the whole card is the target, but only one link
              lands in the accessibility tree. */}
          <Link href={`/contests/${contest.slug}`} className="after:absolute after:inset-0">
            {contest.title}
          </Link>
        </h3>

        {contest.description ? (
          <p className="line-clamp-2 text-sm text-slate-600 dark:text-slate-400">
            {excerpt(contest.description, 140)}
          </p>
        ) : null}

        <div className="mt-auto flex items-center justify-between pt-2 text-sm">
          {contest.prize ? (
            <span className="font-medium text-slate-900 dark:text-slate-100">{contest.prize}</span>
          ) : (
            <span className="text-slate-400">—</span>
          )}

          <span
            className={cn(
              "rounded-full px-2.5 py-1 text-xs font-medium",
              closed && "bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400",
              closingSoon && "bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-200",
              !closed && !closingSoon && "bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300",
            )}
          >
            {deadlineLabel(contest.deadline)}
          </span>
        </div>
      </div>
    </article>
  );
}

export function ContestCardGrid({ contests }: { contests: Contest[] }) {
  if (contests.length === 0) {
    return (
      <p className="rounded-lg border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
        No contests match these filters yet.
      </p>
    );
  }

  return (
    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      {contests.map((contest) => (
        <ContestCard key={contest.id} contest={contest} />
      ))}
    </div>
  );
}
