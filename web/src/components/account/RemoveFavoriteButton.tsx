"use client";

import { useRouter } from "next/navigation";
import { useState, useTransition } from "react";

/**
 * Removes a saved contest, then asks the server to re-render the list.
 *
 * router.refresh() rather than local state: the list is server-rendered, and
 * keeping a parallel client copy in sync is how these two drift apart.
 */
export function RemoveFavoriteButton({ slug, title }: { slug: string; title: string }) {
  const router = useRouter();
  const [pending, startTransition] = useTransition();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function remove() {
    setBusy(true);
    setError(null);

    try {
      const response = await fetch(`/api/favorites/${slug}`, { method: "DELETE" });

      if (!response.ok) {
        const payload = await response.json().catch(() => null);
        setError(payload?.message ?? "Could not remove this contest.");

        return;
      }

      startTransition(() => router.refresh());
    } catch {
      setError("Network error. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="mt-2">
      <button
        type="button"
        onClick={remove}
        disabled={busy || pending}
        aria-label={`Remove ${title} from saved contests`}
        className="text-sm font-medium text-slate-500 underline-offset-4 transition hover:text-rose-600 hover:underline disabled:opacity-50 dark:text-slate-400 dark:hover:text-rose-400"
      >
        {busy || pending ? "Removing…" : "Remove"}
      </button>

      {error ? (
        <p role="alert" className="mt-1 text-sm text-rose-600 dark:text-rose-400">
          {error}
        </p>
      ) : null}
    </div>
  );
}
