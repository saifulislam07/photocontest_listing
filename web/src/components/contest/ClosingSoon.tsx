import Link from "next/link";

import { getClosingSoon } from "@/lib/queries";

/** "24 September 2026". Deadlines are plain dates, so read them as UTC. */
function longDate(value: string | null): string {
  if (!value) return "";

  return new Date(value).toLocaleDateString("en-GB", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "UTC",
  });
}

/**
 * Sidebar list of the contests closing next, soonest first, leaving out the
 * one being viewed. Renders nothing when no deadline falls in the next two
 * weeks.
 */
export async function ClosingSoon({
  excludeSlug,
  limit = 10,
  headingId = "closing-soon-heading",
}: {
  excludeSlug?: string;
  limit?: number;
  /** Unique per instance when a page renders the list twice. */
  headingId?: string;
}) {
  const { data } = await getClosingSoon(limit + 1);
  const contests = data.filter((contest) => contest.slug !== excludeSlug).slice(0, limit);

  if (contests.length === 0) return null;

  return (
    <section aria-labelledby={headingId} className="pt-3">
      <h2
        id={headingId}
        className="text-lg font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300"
      >
        Closing soon
      </h2>
      <ul className="mt-3 space-y-3">
        {contests.map((contest) => (
          <li key={contest.id}>
            <time dateTime={contest.deadline ?? undefined} className="block text-xs text-slate-600 dark:text-slate-400">
              {longDate(contest.deadline)}
            </time>
            <Link
              href={`/contests/${contest.slug}`}
              className="font-semibold leading-snug text-red-700 hover:text-red-900 hover:underline dark:text-red-400 dark:hover:text-red-300"
            >
              {contest.title}
            </Link>
          </li>
        ))}
      </ul>
    </section>
  );
}
