import Link from "next/link";

import type { Contest } from "@/lib/types";
import { cn, daysUntil, deadlineShort, excerpt, formatMoneyShort } from "@/lib/utils";
import { SaveContestButton } from "./SaveContestButton";

/** Deadlines this close get the accent treatment across the whole row. */
const URGENT_DAYS = 3;

function badgeFor(contest: Contest, urgent: boolean) {
  const label = contest.category?.name ?? "Open call";

  if (urgent) return { label: "Closing soon", className: "bg-accent text-accent-foreground" };
  if (contest.is_free) return { label: `${label} · No fee`, className: "bg-moss text-ink-foreground" };

  return { label, className: "bg-foreground text-background" };
}

/** Column headings; widths match the cells in ContestListRow. */
export function ContestListHeader() {
  return (
    <div
      aria-hidden
      className="hidden items-center border-b-2 border-foreground pb-2 text-xs font-medium tracking-wide text-muted-foreground lg:flex"
    >
      <div className="w-36 shrink-0">TYPE</div>
      <div className="flex-1 pr-8">CONTEST</div>
      <div className="w-28 shrink-0 text-center">PRIZE</div>
      <div className="w-32 shrink-0 text-center">DEADLINE</div>
      <div className="w-24 shrink-0 text-center">FEE</div>
      <div className="w-28 shrink-0 text-center">COUNTRY</div>
      <div className="w-32 shrink-0" />
    </div>
  );
}

export function ContestListRow({ contest }: { contest: Contest }) {
  const days = daysUntil(contest.deadline);
  const urgent = days !== null && days >= 0 && days <= URGENT_DAYS;
  const badge = badgeFor(contest, urgent);
  const href = `/contests/${contest.slug}`;
  const summary = excerpt(contest.description, 90);

  return (
    <article
      className={cn(
        "grid grid-cols-[1fr_auto] gap-x-4 gap-y-3 border-b border-border px-1 py-4 lg:flex lg:items-center lg:gap-0 lg:px-0",
        urgent && "bg-accent/5",
      )}
    >
      <div className="col-span-2 lg:w-36 lg:shrink-0 lg:pr-3">
        <span
          title={badge.label}
          className={cn("inline-block max-w-full truncate rounded-xs px-2.5 py-1 align-middle text-xs font-medium", badge.className)}
        >
          {badge.label}
        </span>
      </div>

      <div className="col-span-2 min-w-0 lg:flex-1 lg:pr-8">
        <h3 className="font-headings text-xl leading-tight font-bold">
          <Link href={href} className="hover:underline hover:decoration-accent hover:underline-offset-4">
            {contest.title}
          </Link>
        </h3>
        <p className="mt-0.5 truncate text-xs text-muted-foreground">
          {contest.organizer ? <span className="uppercase">By {contest.organizer}</span> : null}
          {contest.organizer && summary ? " · " : null}
          {summary}
        </p>
      </div>

      <dl className="col-span-2 grid grid-cols-4 gap-2 text-center lg:contents">
        <Cell label="prize" className="lg:w-28" title={contest.prize ?? undefined}>
          {contest.prize || "—"}
        </Cell>
        <Cell label="deadline" className="lg:w-32" valueClassName={urgent ? "text-accent" : undefined}>
          {deadlineShort(contest.deadline)}
        </Cell>
        <Cell label="entry fee" className="lg:w-24">
          <span>{formatMoneyShort(contest.entry_fee, contest.currency)}</span>
        </Cell>
        <Cell label="country" className="lg:w-28" valueClassName="text-sm font-normal text-muted-foreground">
          {contest.country?.name ?? "Worldwide"}
        </Cell>
      </dl>

      <div className="col-span-2 flex justify-end gap-2 lg:w-32 lg:shrink-0">
        <Link
          href={href}
          className="flex-1 rounded-sm bg-foreground px-4 py-2 text-center text-sm font-medium text-background transition hover:opacity-85 lg:flex-none"
        >
          Enter<span className="sr-only"> {contest.title}</span>
        </Link>
        <SaveContestButton slug={contest.slug} title={contest.title} />
      </div>
    </article>
  );
}

function Cell({
  label,
  children,
  className,
  valueClassName,
  title,
}: {
  label: string;
  children: React.ReactNode;
  className?: string;
  valueClassName?: string;
  title?: string;
}) {
  return (
    <div className={cn("flex min-w-0 flex-col-reverse lg:shrink-0 lg:px-1", className)}>
      <dt className="text-xs text-muted-foreground">{label}</dt>
      <dd title={title} className={cn("line-clamp-2 text-sm font-medium lg:text-base", valueClassName)}>
        {children}
      </dd>
    </div>
  );
}

export function ContestList({ contests }: { contests: Contest[] }) {
  if (contests.length === 0) {
    return (
      <p className="rounded-lg border border-dashed border-border p-10 text-center text-sm text-muted-foreground">
        No contests match these filters yet.
      </p>
    );
  }

  return (
    <div>
      <ContestListHeader />
      {contests.map((contest) => (
        <ContestListRow key={contest.id} contest={contest} />
      ))}
    </div>
  );
}
