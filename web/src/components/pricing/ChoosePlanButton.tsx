"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";

import { useSession } from "@/hooks/useSession";
import { cn } from "@/lib/utils";

/**
 * The pricing page is static, so who is looking is only known here. Signed-in
 * viewers subscribe straight away; everyone else is sent to create an account
 * and brought back to the pricing page afterwards.
 */
export function ChoosePlanButton({
  slug,
  name,
  className,
}: {
  slug: string;
  name: string;
  className?: string;
}) {
  const router = useRouter();
  const session = useSession();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function choose() {
    if (session.status !== "authenticated") {
      router.push(`/register?next=${encodeURIComponent("/pricing")}`);

      return;
    }

    setBusy(true);
    setError(null);

    try {
      const response = await fetch(`/api/packages/${slug}/subscribe`, { method: "POST" });

      if (response.status === 401) {
        router.push(`/login?next=${encodeURIComponent("/pricing")}`);

        return;
      }

      if (!response.ok) {
        const payload = await response.json().catch(() => null);
        setError(payload?.message ?? "Could not start this plan.");
        setBusy(false);

        return;
      }

      router.push("/u/subscriptions");
    } catch {
      setError("Network error. Please try again.");
      setBusy(false);
    }
  }

  return (
    <>
      <button
        type="button"
        onClick={choose}
        disabled={busy || session.status === "loading"}
        className={cn("disabled:opacity-60", className)}
      >
        {busy ? "Starting…" : `Choose ${name}`}
      </button>
      {error ? (
        <p role="alert" className="mt-2 text-sm text-rose-600 dark:text-rose-400">
          {error}
        </p>
      ) : null}
    </>
  );
}
