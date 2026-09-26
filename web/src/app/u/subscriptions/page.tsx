import type { Metadata } from "next";
import Link from "next/link";

import { PaymentForm } from "@/components/account/PaymentForm";
import {
  getActiveSubscription,
  getLinkAccess,
  getPendingSubscription,
  getSubscriptionHistory,
  requireToken,
} from "@/lib/account";
import { getSiteContent } from "@/lib/site-content";
import type { UserSubscription } from "@/lib/types";
import { cn, formatDate, formatMoney } from "@/lib/utils";

export const metadata: Metadata = { title: "Subscription" };

export default async function SubscriptionsPage() {
  const token = await requireToken("/u/subscriptions");

  const [active, pending, history, access, content] = await Promise.all([
    getActiveSubscription(token),
    getPendingSubscription(token),
    getSubscriptionHistory(token),
    getLinkAccess(token),
    getSiteContent(),
  ]);

  return (
    <div className="space-y-10">
      <header>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
          Subscription
        </h1>
      </header>

      {pending ? (
        <PendingPlan subscription={pending} instructions={content.payment_instructions} />
      ) : null}

      {active ? (
        <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-6 dark:border-emerald-900 dark:bg-emerald-950">
          <div className="flex flex-wrap items-start justify-between gap-4">
            <div>
              <p className="text-sm text-emerald-800 dark:text-emerald-200">Current plan</p>
              <p className="mt-1 text-xl font-semibold text-slate-900 dark:text-slate-50">
                {active.package?.name ?? "Subscription"}
              </p>
              <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                {active.package?.has_unlimited_access
                  ? "Unlimited submission links"
                  : `${active.package?.daily_link_view_limit ?? 0} submission links per day`}
              </p>
            </div>

            <div className="text-right text-sm">
              <p className="text-slate-600 dark:text-slate-400">Runs until</p>
              <p className="font-medium text-slate-900 dark:text-slate-50">
                {formatDate(active.ends_at)}
              </p>
            </div>
          </div>

          {access ? (
            <p className="mt-4 border-t border-emerald-200 pt-4 text-sm text-emerald-900 dark:border-emerald-900 dark:text-emerald-100">
              {access.unlimited
                ? "You have unlimited access today."
                : `${access.remaining ?? 0} of ${access.daily_limit ?? 0} links left today.`}
            </p>
          ) : null}
        </div>
      ) : (
        <div className="rounded-xl border border-slate-200 p-6 dark:border-slate-800">
          <p className="font-medium text-slate-900 dark:text-slate-50">
            You&apos;re on the free plan
          </p>
          <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
            {access
              ? `${access.remaining ?? 0} of ${access.daily_limit ?? 0} submission links left today.`
              : "A daily allowance of submission links is included."}
          </p>
          <Link
            href="/pricing"
            className="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-sky-500 dark:hover:bg-sky-400"
          >
            See plans
          </Link>
        </div>
      )}

      <section>
        <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-50">History</h2>

        {history.data.length === 0 ? (
          <p className="mt-4 rounded-lg border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
            No subscriptions yet.
          </p>
        ) : (
          <div className="mt-4 overflow-x-auto">
            <table className="w-full min-w-lg text-left text-sm">
              <thead className="border-b border-slate-200 text-slate-500 dark:border-slate-800 dark:text-slate-400">
                <tr>
                  <th scope="col" className="py-2 pr-4 font-medium">Plan</th>
                  <th scope="col" className="py-2 pr-4 font-medium">Status</th>
                  <th scope="col" className="py-2 pr-4 font-medium">Started</th>
                  <th scope="col" className="py-2 pr-4 font-medium">Ends</th>
                  <th scope="col" className="py-2 font-medium">Price</th>
                </tr>
              </thead>
              <tbody>
                {history.data.map((subscription) => (
                  <tr
                    key={subscription.id}
                    className="border-b border-slate-100 last:border-0 dark:border-slate-800"
                  >
                    <td className="py-3 pr-4 font-medium text-slate-900 dark:text-slate-100">
                      {subscription.package?.name ?? "—"}
                    </td>
                    <td className="py-3 pr-4">
                      <StatusBadge status={subscription.status} />
                    </td>
                    <td className="py-3 pr-4 text-slate-600 dark:text-slate-400">
                      {formatDate(subscription.starts_at)}
                    </td>
                    <td className="py-3 pr-4 text-slate-600 dark:text-slate-400">
                      {formatDate(subscription.ends_at)}
                    </td>
                    <td className="py-3 text-slate-600 dark:text-slate-400">
                      {subscription.package
                        ? formatMoney(subscription.package.price, subscription.package.currency)
                        : "—"}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  );
}

function PendingPlan({
  subscription,
  instructions,
}: {
  subscription: UserSubscription;
  instructions: string;
}) {
  const plan = subscription.package;
  const payment = subscription.payment;

  return (
    <div className="rounded-xl border border-amber-200 bg-amber-50 p-6 dark:border-amber-900 dark:bg-amber-950">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <p className="text-sm text-amber-900 dark:text-amber-200">Waiting for payment</p>
          <p className="mt-1 text-xl font-semibold text-slate-900 dark:text-slate-50">
            {plan?.name ?? "Subscription"}
          </p>
        </div>
        {plan ? (
          <p className="text-right text-sm">
            <span className="block text-slate-600 dark:text-slate-400">Amount to pay</span>
            <span className="font-medium text-slate-900 dark:text-slate-50">
              {formatMoney(plan.price, plan.currency)}
            </span>
          </p>
        ) : null}
      </div>

      {payment?.status === "pending" ? (
        <p className="mt-4 border-t border-amber-200 pt-4 text-sm text-slate-700 dark:border-amber-900 dark:text-slate-300">
          We received your payment reference{" "}
          <span className="font-mono font-medium">{payment.transaction_id}</span>
          {payment.submitted_at ? ` on ${formatDate(payment.submitted_at)}` : ""}. Your plan
          starts as soon as an admin verifies it.
        </p>
      ) : (
        <div className="mt-4 border-t border-amber-200 pt-4 dark:border-amber-900">
          {payment?.status === "rejected" ? (
            <p role="alert" className="mb-3 text-sm text-rose-700 dark:text-rose-300">
              Your last payment ({payment.transaction_id}) could not be verified. Please check
              the transaction ID and submit it again.
            </p>
          ) : null}
          <p className="whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">
            {instructions}
          </p>
          <PaymentForm subscriptionId={subscription.id} />
        </div>
      )}
    </div>
  );
}

function StatusBadge({ status }: { status: UserSubscription["status"] }) {
  const styles: Record<UserSubscription["status"], string> = {
    active: "bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100",
    expired: "bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300",
    cancelled: "bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300",
    pending_payment: "bg-amber-100 text-amber-900 dark:bg-amber-900 dark:text-amber-100",
  };

  const labels: Record<UserSubscription["status"], string> = {
    active: "Active",
    expired: "Expired",
    cancelled: "Cancelled",
    pending_payment: "Awaiting payment",
  };

  return (
    <span className={cn("rounded-full px-2.5 py-1 text-xs font-medium", styles[status])}>
      {labels[status]}
    </span>
  );
}
