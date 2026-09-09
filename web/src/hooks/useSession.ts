"use client";

import { useEffect, useState } from "react";

import type { User } from "@/lib/types";

export type SessionState =
  | { status: "loading"; user: null }
  | { status: "authenticated"; user: User }
  | { status: "anonymous"; user: null };

/**
 * Client-side session lookup (plan 5.1).
 *
 * The token stays in an httpOnly cookie; this only asks our own server who the
 * viewer is. Doing it here rather than in a Server Component is what keeps the
 * surrounding page statically rendered and CDN-cacheable.
 */
export function useSession(): SessionState {
  const [state, setState] = useState<SessionState>({ status: "loading", user: null });

  useEffect(() => {
    const controller = new AbortController();

    fetch("/api/auth/session", { signal: controller.signal })
      .then((response) => (response.ok ? response.json() : null))
      .then((payload) => {
        setState(
          payload?.user
            ? { status: "authenticated", user: payload.user }
            : { status: "anonymous", user: null },
        );
      })
      .catch(() => {
        // An aborted or failed lookup means "we don't know", which for every
        // UI decision here is the same as signed out.
        if (!controller.signal.aborted) setState({ status: "anonymous", user: null });
      });

    return () => controller.abort();
  }, []);

  return state;
}
