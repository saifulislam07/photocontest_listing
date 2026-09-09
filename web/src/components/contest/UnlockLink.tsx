"use client";

import Link from "next/link";
import { useEffect, useState } from "react";

import { useSession } from "@/hooks/useSession";
import type { LinkAccess, UnlockedLink } from "@/lib/types";

type State =
  | { kind: "idle" }
  | { kind: "loading" }
  | { kind: "unlocked"; url: string; access: LinkAccess }
  | { kind: "paywalled"; message: string; access: LinkAccess | null }
  | { kind: "signin" }
  | { kind: "error"; message: string };

/**
 * The submission link is the product (plan 5.1).
 *
 * It is never rendered into the HTML — the API withholds it until the user
 * spends quota — so this is client-only and uncacheable by design. Putting it
 * in an ISR page would hand the paid link to every crawler.
 */
export function UnlockLink({ slug }: { slug: string }) {
  const session = useSession();
  const [state, setState] = useState<State>({ kind: "idle" });
  const [quota, setQuota] = useState<LinkAccess | null>(null);

  const isAuthenticated = session.status === "authenticated";

  useEffect(() => {
    if (!isAuthenticated) return;

    const controller = new AbortController();

    fetch("/api/link-view-status", { signal: controller.signal })
      .then((response) => (response.ok ? response.json() : null))
      .then((payload) => setQuota(payload?.access ?? null))
      // The quota line is informational; failing to load it must not block the
      // unlock button itself.
      .catch(() => {});

    return () => controller.abort();
  }, [isAuthenticated]);

  async function unlock() {
    if (!isAuthenticated) {
      setState({ kind: "signin" });

      return;
    }

    setState({ kind: "loading" });

    try {
      // The relay attaches the httpOnly cookie's token server-side; the
      // browser never holds it.
      const response = await fetch(`/api/contests/${slug}/unlock`, { method: "POST" });
      const payload = await response.json().catch(() => null);

      if (response.status === 401) {
        setState({ kind: "signin" });

        return;
      }

      if (response.status === 402) {
        setState({
          kind: "paywalled",
          message: payload?.message ?? "You have used your free views for today.",
          access: payload?.data ?? null,
        });

        return;
      }

      if (!response.ok) {
        setState({ kind: "error", message: payload?.message ?? "Could not unlock this link." });

        return;
      }

      const data = payload.data as UnlockedLink;
      const url = data.submission_url ?? data.official_url;

      if (!url) {
        setState({ kind: "error", message: "This contest has no submission link on file." });

        return;
      }

      setState({ kind: "unlocked", url, access: data.access });
    } catch {
      setState({ kind: "error", message: "Network error. Please try again." });
    }
  }

  if (state.kind === "unlocked") {
    return (
      <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900 dark:bg-emerald-950">
        <p className="text-sm font-medium text-emerald-900 dark:text-emerald-100">
          Submission link unlocked
        </p>
        <a
          href={state.url}
          target="_blank"
          rel="noreferrer nofollow"
          className="mt-3 inline-block break-all rounded-md bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700"
        >
          Go to the contest site →
        </a>
        <p className="mt-3 text-xs text-emerald-800 dark:text-emerald-300">
          <RemainingLabel access={state.access} />
        </p>
      </div>
    );
  }

  if (state.kind === "signin") {
    return (
      <Panel tone="sky" title="Sign in to open the submission link">
        <p className="text-sm text-slate-600 dark:text-slate-300">
          Free accounts get a daily allowance of contest links.
        </p>
        <div className="mt-4 flex gap-2">
          <Link
            href={`/login?next=/contests/${slug}`}
            className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 dark:bg-sky-500 dark:hover:bg-sky-400"
          >
            Log in
          </Link>
          <Link
            href={`/register?next=/contests/${slug}`}
            className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-white dark:border-slate-600 dark:text-slate-200"
          >
            Create an account
          </Link>
        </div>
      </Panel>
    );
  }

  if (state.kind === "paywalled") {
    return (
      <Panel tone="amber" title="Daily limit reached">
        <p className="text-sm text-slate-700 dark:text-slate-300">{state.message}</p>
        <Link
          href="/pricing"
          className="mt-4 inline-block rounded-md bg-amber-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-amber-700"
        >
          See subscription plans
        </Link>
      </Panel>
    );
  }

  return (
    <div className="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
      <p className="text-sm font-medium text-slate-900 dark:text-slate-100">
        Ready to enter?
      </p>
      <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
        Open the official submission page for this contest.
      </p>

      <button
        type="button"
        onClick={unlock}
        disabled={state.kind === "loading"}
        className="mt-4 w-full rounded-md bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
      >
        {state.kind === "loading" ? "Unlocking…" : "Show submission link"}
      </button>

      {quota ? (
        <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
          <RemainingLabel access={quota} />
        </p>
      ) : null}

      {state.kind === "error" ? (
        <p role="alert" className="mt-3 text-sm text-rose-600 dark:text-rose-400">
          {state.message}
        </p>
      ) : null}
    </div>
  );
}

function RemainingLabel({ access }: { access: LinkAccess }) {
  if (access.unlimited) return <>Unlimited access with your subscription.</>;

  return (
    <>
      {access.remaining ?? 0} of {access.daily_limit ?? 0} free links left today.
    </>
  );
}

function Panel({
  tone,
  title,
  children,
}: {
  tone: "sky" | "amber";
  title: string;
  children: React.ReactNode;
}) {
  const tones = {
    sky: "border-sky-200 bg-sky-50 dark:border-sky-900 dark:bg-sky-950",
    amber: "border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950",
  } as const;

  return (
    <div className={`rounded-xl border p-5 ${tones[tone]}`}>
      <p className="text-sm font-semibold text-slate-900 dark:text-slate-100">{title}</p>
      {children}
    </div>
  );
}
