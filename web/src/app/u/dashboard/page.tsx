import type { Metadata } from "next";
import Link from "next/link";

import { StatCard } from "@/components/account/StatCard";
import { ContestCardGrid } from "@/components/contest/ContestCard";
import {
  getActiveSubscription,
  getFavorites,
  getLinkAccess,
  getProfile,
  getViewedContests,
  requireToken,
} from "@/lib/account";
import { formatDate } from "@/lib/utils";

export const metadata: Metadata = { title: "Dashboard" };

export default async function DashboardPage() {
  const token = await requireToken("/u/dashboard");

  // Five independent reads; running them in sequence would make this the
  // slowest page on the site for no reason.
  const [profile, access, subscription, favorites, viewed] = await Promise.all([
    getProfile(token),
    getLinkAccess(token),
    getActiveSubscription(token),
    getFavorites(token),
    getViewedContests(token),
  ]);

  const recentlyViewed = (viewed ?? []).slice(0, 3);

  return (
    <div className="space-y-10">
      <header>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
          {profile ? `Welcome back, ${profile.name.split(" ")[0]}` : "Dashboard"}
        </h1>
        <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
          Your contest activity at a glance.
        </p>
      </header>

      {profile && !profile.email_verified_at ? (
        <p className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
          Your email address is not verified yet. Check your inbox — some
          features stay locked until it is.
        </p>
      ) : null}

      <div className="grid gap-4 sm:grid-cols-3">
        <StatCard
          label="Links left today"
          value={access?.unlimited ? "Unlimited" : (access?.remaining ?? 0)}
          hint={
            access?.unlimited
              ? "Included in your subscription"
              : `of ${access?.daily_limit ?? 0} per day`
          }
        />
        <StatCard
          label="Saved contests"
          value={favorites.meta.total ?? favorites.data.length}
        />
        <StatCard
          label="Plan"
          value={subscription?.package?.name ?? "Free"}
          hint={
            subscription?.ends_at
              ? `Renews ${formatDate(subscription.ends_at)}`
              : "No active subscription"
          }
        />
      </div>

      {!subscription ? (
        <div className="rounded-xl border border-sky-200 bg-sky-50 p-5 dark:border-sky-900 dark:bg-sky-950">
          <p className="font-medium text-slate-900 dark:text-slate-100">
            Running out of links?
          </p>
          <p className="mt-1 text-sm text-slate-600 dark:text-slate-300">
            A subscription lifts the daily cap so you can enter as many contests
            as you like.
          </p>
          <Link
            href="/pricing"
            className="mt-4 inline-block rounded-md bg-sky-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-sky-700"
          >
            See plans
          </Link>
        </div>
      ) : null}

      <Section
        title="Saved contests"
        href="/u/favorites"
        linkLabel="See all"
        empty="You haven't saved any contests yet."
        isEmpty={favorites.data.length === 0}
      >
        <ContestCardGrid contests={favorites.data.slice(0, 3)} />
      </Section>

      <Section
        title="Recently viewed"
        empty="Contests you open will show up here."
        isEmpty={recentlyViewed.length === 0}
      >
        <ContestCardGrid contests={recentlyViewed} />
      </Section>
    </div>
  );
}

function Section({
  title,
  href,
  linkLabel,
  empty,
  isEmpty,
  children,
}: {
  title: string;
  href?: string;
  linkLabel?: string;
  empty: string;
  isEmpty: boolean;
  children: React.ReactNode;
}) {
  return (
    <section>
      <div className="mb-4 flex items-center justify-between gap-3">
        <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-50">{title}</h2>
        {href && linkLabel && !isEmpty ? (
          <Link
            href={href}
            className="text-sm font-medium text-sky-700 hover:text-sky-900 dark:text-sky-400"
          >
            {linkLabel} →
          </Link>
        ) : null}
      </div>

      {isEmpty ? (
        <p className="rounded-lg border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
          {empty}
        </p>
      ) : (
        children
      )}
    </section>
  );
}
