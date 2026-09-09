"use client";

import { useState } from "react";

import { env } from "@/lib/env";

type State = { kind: "idle" } | { kind: "sending" } | { kind: "done" } | { kind: "error"; message: string };

/**
 * Footer signup. Talks to Laravel directly rather than through a relay — there
 * is no token involved, so there is nothing to keep out of the browser.
 */
export function NewsletterForm() {
  const [email, setEmail] = useState("");
  const [state, setState] = useState<State>({ kind: "idle" });

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setState({ kind: "sending" });

    try {
      const response = await fetch(`${env.apiUrl}/api/v1/newsletter/subscribe`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ email, source: "footer" }),
      });

      const payload = await response.json().catch(() => null);

      if (!response.ok) {
        setState({
          kind: "error",
          // Field errors are more specific than the generic message.
          message: payload?.errors?.email?.[0] ?? payload?.message ?? "Could not subscribe.",
        });

        return;
      }

      setEmail("");
      setState({ kind: "done" });
    } catch {
      setState({ kind: "error", message: "Network error. Please try again." });
    }
  }

  if (state.kind === "done") {
    return (
      <p className="mt-4 rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
        You&apos;re on the list. Check your inbox to confirm.
      </p>
    );
  }

  return (
    <form method="post" onSubmit={submit} className="mt-4 space-y-2">
      <div className="flex gap-2">
        <label htmlFor="newsletter-email" className="sr-only">
          Email address
        </label>
        <input
          id="newsletter-email"
          type="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          placeholder="you@example.com"
          className="min-w-0 flex-1 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
        />
        <button
          type="submit"
          disabled={state.kind === "sending"}
          className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-50 dark:bg-sky-500 dark:hover:bg-sky-400"
        >
          {state.kind === "sending" ? "…" : "Join"}
        </button>
      </div>

      {state.kind === "error" ? (
        <p role="alert" className="text-sm text-rose-600 dark:text-rose-400">
          {state.message}
        </p>
      ) : null}
    </form>
  );
}
