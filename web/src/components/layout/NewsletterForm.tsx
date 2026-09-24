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
      <p className="mt-5 max-w-90 rounded-sm bg-ink-foreground/10 px-4 py-3 text-sm text-ink-foreground">
        You&apos;re on the list. Check your inbox to confirm.
      </p>
    );
  }

  return (
    <form method="post" onSubmit={submit} className="mt-5 max-w-90 space-y-2">
      <div className="flex">
        <label htmlFor="newsletter-email" className="sr-only">
          Email address
        </label>
        <input
          id="newsletter-email"
          type="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          placeholder="you@studio.com"
          className="min-w-0 flex-1 rounded-l-sm bg-ink-foreground/10 px-4 py-3 text-sm text-ink-foreground outline-none placeholder:text-ink-foreground/60 focus:ring-2 focus:ring-accent focus:ring-inset"
        />
        <button
          type="submit"
          disabled={state.kind === "sending"}
          className="rounded-r-sm bg-accent px-5 text-sm font-medium text-accent-foreground transition hover:brightness-110 disabled:opacity-50"
        >
          {state.kind === "sending" ? "…" : "Subscribe"}
        </button>
      </div>

      {state.kind === "error" ? (
        <p role="alert" className="text-sm text-[#ff9a7e]">
          {state.message}
        </p>
      ) : null}
    </form>
  );
}
