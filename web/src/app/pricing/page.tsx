import type { Metadata } from "next";
import { ChoosePlanButton } from "@/components/pricing/ChoosePlanButton";
import { getPackages } from "@/lib/queries";
import { cn, formatMoney } from "@/lib/utils";

export const revalidate = 3600;

export const metadata: Metadata = {
  title: "Pricing",
  description:
    "Subscription plans for unlimited access to contest submission links.",
  alternates: { canonical: "/pricing" },
};

export default async function PricingPage() {
  const { data: packages } = await getPackages();

  return (
    <div className="mx-auto max-w-5xl px-4 py-16">
      <header className="text-center">
        <h1 className="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl dark:text-slate-50">
          Enter as many contests as you like
        </h1>
        <p className="mx-auto mt-3 max-w-xl text-slate-600 dark:text-slate-400">
          Free accounts get a small daily allowance of submission links.
          Subscribers get more, or no limit at all.
        </p>
      </header>

      <div className="mt-12 grid gap-6 md:grid-cols-3">
        {packages.map((plan) => (
          <div
            key={plan.id}
            className={cn(
              "flex flex-col rounded-2xl border p-6",
              plan.is_featured
                ? "border-sky-500 shadow-lg ring-1 ring-sky-500 dark:border-sky-400 dark:ring-sky-400"
                : "border-slate-200 dark:border-slate-800",
            )}
          >
            {plan.is_featured ? (
              <span className="mb-3 self-start rounded-full bg-sky-100 px-3 py-1 text-xs font-medium text-sky-800 dark:bg-sky-900 dark:text-sky-100">
                Most popular
              </span>
            ) : null}

            <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-50">
              {plan.name}
            </h2>

            <p className="mt-3">
              <span className="text-3xl font-semibold text-slate-900 dark:text-slate-50">
                {formatMoney(plan.price, plan.currency)}
              </span>
              <span className="ml-1 text-sm text-slate-500 dark:text-slate-400">
                / {plan.duration_days} days
              </span>
            </p>

            <ul className="mt-6 flex-1 space-y-2 text-sm text-slate-600 dark:text-slate-400">
              <li>
                {plan.has_unlimited_access
                  ? "Unlimited submission links"
                  : `${plan.daily_link_view_limit ?? 0} submission links per day`}
              </li>
              <li>Saved contests and deadline reminders</li>
              <li>Access on web and mobile</li>
            </ul>

            <ChoosePlanButton
              slug={plan.slug}
              name={plan.name}
              className={cn(
                "mt-6 rounded-md px-4 py-2.5 text-center text-sm font-medium transition",
                plan.is_featured
                  ? "bg-sky-600 text-white hover:bg-sky-700"
                  : "border border-slate-300 text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800",
              )}
            />
          </div>
        ))}
      </div>

      {packages.length === 0 ? (
        <p className="mt-12 text-center text-slate-500 dark:text-slate-400">
          No plans are available right now.
        </p>
      ) : null}
    </div>
  );
}
