"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";

/** Mirrors App\Models\Payment::MANUAL_METHODS. */
const METHODS = [
  { value: "bkash", label: "bKash" },
  { value: "nagad", label: "Nagad" },
  { value: "rocket", label: "Rocket" },
  { value: "bank", label: "Bank transfer" },
  { value: "other", label: "Other" },
];

/**
 * The member reports the transfer they made for a plan. An admin checks the
 * reference and approves it, which is what starts the plan.
 */
export function PaymentForm({ subscriptionId }: { subscriptionId: number }) {
  const router = useRouter();
  const [method, setMethod] = useState(METHODS[0].value);
  const [transactionId, setTransactionId] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError(null);

    try {
      const response = await fetch(`/api/subscriptions/${subscriptionId}/payment`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ method, transaction_id: transactionId }),
      });

      if (response.status === 401) {
        router.push(`/login?next=${encodeURIComponent("/u/subscriptions")}`);

        return;
      }

      if (!response.ok) {
        const payload = await response.json().catch(() => null);
        setError(
          payload?.errors?.transaction_id?.[0] ??
            payload?.errors?.method?.[0] ??
            payload?.message ??
            "Could not submit the payment.",
        );
        setBusy(false);

        return;
      }

      // The page is a Server Component; refreshing re-reads the pending plan
      // and shows "under review" in place of this form.
      router.refresh();
    } catch {
      setError("Network error. Please try again.");
      setBusy(false);
    }
  }

  return (
    <form onSubmit={submit} className="mt-4 grid gap-3 sm:grid-cols-[10rem_1fr_auto] sm:items-end">
      <label className="block text-sm">
        <span className="text-slate-700 dark:text-slate-300">Paid with</span>
        <select
          value={method}
          onChange={(event) => setMethod(event.target.value)}
          className="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
        >
          {METHODS.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      </label>

      <label className="block text-sm">
        <span className="text-slate-700 dark:text-slate-300">Transaction ID</span>
        <input
          required
          maxLength={100}
          value={transactionId}
          onChange={(event) => setTransactionId(event.target.value)}
          placeholder="e.g. 9FX3K2L7QP"
          className="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
        />
      </label>

      <button
        type="submit"
        disabled={busy}
        className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
      >
        {busy ? "Submitting…" : "Submit payment"}
      </button>

      {error ? (
        <p role="alert" className="text-sm text-rose-600 sm:col-span-3 dark:text-rose-400">
          {error}
        </p>
      ) : null}
    </form>
  );
}
