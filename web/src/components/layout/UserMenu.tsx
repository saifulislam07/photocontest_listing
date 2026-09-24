"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";

import { useSession } from "@/hooks/useSession";

/**
 * Signed-out state is two links; signed-in is a small menu.
 *
 * The session is resolved on the client rather than passed down from a Server
 * Component: reading the cookie on the server would make every page that
 * renders this header dynamic, which is exactly what plan 5.1 avoids.
 */
export function UserMenu() {
  const router = useRouter();
  const session = useSession();
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);

  // While the lookup is in flight, render the same width as the signed-out
  // state so the header does not jump when it resolves.
  if (session.status === "loading") {
    return <div aria-hidden className="h-9 w-32" />;
  }

  const user = session.user;

  if (!user) {
    return (
      <div className="flex shrink-0 items-center gap-2">
        <Link
          href="/login"
          className="rounded-sm px-3 py-2.5 text-sm font-medium text-muted-foreground hover:text-foreground"
        >
          Log in
        </Link>
        <Link
          href="/register"
          className="rounded-sm border border-foreground px-4 py-2.5 text-sm font-medium text-foreground transition hover:bg-foreground hover:text-background"
        >
          Sign up
        </Link>
      </div>
    );
  }

  async function logout() {
    setBusy(true);

    try {
      await fetch("/api/auth/logout", { method: "POST" });
      setOpen(false);
      router.push("/");
      // Drops any cached per-user data the router is holding.
      router.refresh();
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="relative">
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        aria-expanded={open}
        aria-haspopup="menu"
        className="flex items-center gap-2 rounded-sm px-3 py-2 text-sm font-medium text-foreground hover:bg-secondary"
      >
        <span className="flex size-7 items-center justify-center rounded-full bg-foreground font-headings text-sm font-bold text-background">
          {user.name.slice(0, 1).toUpperCase()}
        </span>
        <span className="hidden sm:inline">{user.name.split(" ")[0]}</span>
      </button>

      {open ? (
        <div
          role="menu"
          className="absolute right-0 z-40 mt-2 w-52 overflow-hidden rounded-lg border border-border bg-input py-1 shadow-lg"
        >
          {[
            { href: "/u/dashboard", label: "Dashboard" },
            { href: "/u/favorites", label: "Saved contests" },
            { href: "/u/subscriptions", label: "Subscription" },
            { href: "/u/profile", label: "Profile" },
          ].map((item) => (
            <Link
              key={item.href}
              href={item.href}
              role="menuitem"
              onClick={() => setOpen(false)}
              className="block px-4 py-2 text-sm text-foreground hover:bg-secondary"
            >
              {item.label}
            </Link>
          ))}

          <button
            type="button"
            role="menuitem"
            onClick={logout}
            disabled={busy}
            className="block w-full border-t border-border px-4 py-2 text-left text-sm text-foreground hover:bg-secondary disabled:opacity-50"
          >
            {busy ? "Logging out…" : "Log out"}
          </button>
        </div>
      ) : null}
    </div>
  );
}
