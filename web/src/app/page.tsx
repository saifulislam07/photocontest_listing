import Link from "next/link";

import { ContestCardGrid } from "@/components/contest/ContestCard";
import { getHome } from "@/lib/queries";
import { formatDate } from "@/lib/utils";

/**
 * Home — identical for every visitor and the highest-traffic page, so it is
 * statically rendered and revalidated every 5 minutes (plan 5.1). Almost all
 * of its traffic is served from the CDN and never reaches Laravel.
 */
export const revalidate = 300;

export default async function HomePage() {
  const home = await getHome();

  return (
    <>
      <section className="border-b border-slate-200 bg-gradient-to-b from-slate-50 to-white dark:border-slate-800 dark:from-slate-900 dark:to-slate-950">
        <div className="mx-auto max-w-6xl px-4 py-16 sm:py-24">
          <h1 className="max-w-3xl text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-slate-50">
            Every photography contest worth entering, in one place.
          </h1>
          <p className="mt-4 max-w-2xl text-lg text-slate-600 dark:text-slate-400">
            Entry fees, prizes and deadlines for open competitions worldwide —
            checked by editors, updated daily.
          </p>

          <div className="mt-8 flex flex-wrap gap-3">
            <Link
              href="/contests"
              className="rounded-md bg-slate-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-700 dark:bg-sky-500 dark:hover:bg-sky-400"
            >
              Browse all contests
            </Link>
            <Link
              href="/contests/free"
              className="rounded-md border border-slate-300 px-5 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
            >
              Free to enter
            </Link>
          </div>
        </div>
      </section>

      <div className="mx-auto max-w-6xl space-y-16 px-4 py-16">
        <Section
          title="Featured contests"
          description="Recently published competitions."
          href="/contests"
          linkLabel="See all"
        >
          <ContestCardGrid contests={home.featured_contests} />
        </Section>

        <Section
          title="Closing soon"
          description="Deadlines coming up — enter before they pass."
          href="/contests/deadline-soon"
          linkLabel="See all closing soon"
        >
          <ContestCardGrid contests={home.deadline_soon} />
        </Section>

        {home.categories.length > 0 ? (
          <Section title="Browse by category" description="Find contests in your field.">
            <div className="flex flex-wrap gap-2">
              {home.categories.map((category) => (
                <Link
                  key={category.id}
                  href={`/categories/${category.slug}`}
                  className="rounded-full border border-slate-200 px-4 py-2 text-sm text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                  {category.name}
                  {typeof category.contests_count === "number" ? (
                    <span className="ml-2 text-xs text-slate-400">{category.contests_count}</span>
                  ) : null}
                </Link>
              ))}
            </div>
          </Section>
        ) : null}

        {home.latest_posts.length > 0 ? (
          <Section title="From the blog" href="/blog" linkLabel="All posts">
            <div className="grid gap-5 sm:grid-cols-2">
              {home.latest_posts.map((post) => (
                <Link
                  key={post.id}
                  href={`/blog/${post.slug}`}
                  className="rounded-xl border border-slate-200 p-5 transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:hover:border-slate-700 dark:hover:bg-slate-900"
                >
                  <p className="text-xs text-slate-500 dark:text-slate-400">
                    {formatDate(post.published_at)}
                  </p>
                  <h3 className="mt-2 font-semibold text-slate-900 dark:text-slate-50">
                    {post.title}
                  </h3>
                  {post.excerpt ? (
                    <p className="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">
                      {post.excerpt}
                    </p>
                  ) : null}
                </Link>
              ))}
            </div>
          </Section>
        ) : null}
      </div>
    </>
  );
}

function Section({
  title,
  description,
  href,
  linkLabel,
  children,
}: {
  title: string;
  description?: string;
  href?: string;
  linkLabel?: string;
  children: React.ReactNode;
}) {
  return (
    <section>
      <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
            {title}
          </h2>
          {description ? (
            <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">{description}</p>
          ) : null}
        </div>

        {href && linkLabel ? (
          <Link
            href={href}
            className="text-sm font-medium text-sky-700 hover:text-sky-900 dark:text-sky-400 dark:hover:text-sky-300"
          >
            {linkLabel} →
          </Link>
        ) : null}
      </div>

      {children}
    </section>
  );
}
