"use client";

import { usePathname, useRouter } from "next/navigation";
import { useState } from "react";

import { cn } from "@/lib/utils";

/**
 * Bookmark toggle on a listing row.
 *
 * The listing is static and shared by every visitor, so it cannot know which
 * rows this viewer already saved; the button starts unsaved and tracks what
 * happens in this session. Saving twice is harmless on the API side.
 */
export function SaveContestButton({ slug, title }: { slug: string; title: string }) {
  const router = useRouter();
  const pathname = usePathname();
  const [saved, setSaved] = useState(false);
  const [busy, setBusy] = useState(false);

  async function toggle() {
    setBusy(true);

    try {
      const response = await fetch(`/api/favorites/${slug}`, { method: saved ? "DELETE" : "POST" });

      if (response.status === 401) {
        router.push(`/login?next=${encodeURIComponent(pathname)}`);

        return;
      }

      if (response.ok) setSaved(!saved);
    } finally {
      setBusy(false);
    }
  }

  return (
    <button
      type="button"
      onClick={toggle}
      disabled={busy}
      aria-pressed={saved}
      aria-label={saved ? `Remove ${title} from saved contests` : `Save ${title}`}
      className={cn(
        "flex items-center justify-center rounded-sm border px-3 py-2 transition disabled:opacity-50",
        saved
          ? "border-foreground bg-foreground text-background"
          : "border-border text-foreground hover:border-foreground",
      )}
    >
      <svg aria-hidden width="15" height="15" viewBox="0 0 24 24">
        <path
          fill={saved ? "currentColor" : "none"}
          stroke="currentColor"
          strokeLinecap="round"
          strokeLinejoin="round"
          strokeWidth="3"
          d="M17 3a2 2 0 0 1 2 2v15a1 1 0 0 1-1.496.868l-4.512-2.578a2 2 0 0 0-1.984 0l-4.512 2.578A1 1 0 0 1 5 20V5a2 2 0 0 1 2-2z"
        />
      </svg>
    </button>
  );
}
