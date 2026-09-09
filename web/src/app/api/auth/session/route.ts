import { NextResponse } from "next/server";

import { getCurrentUser } from "@/lib/auth";

/**
 * The current user, read from the httpOnly cookie server-side.
 *
 * This exists so that no *page* has to call cookies(). Reading cookies in a
 * Server Component opts the whole route out of static rendering, and the
 * caching strategy in plan 5.1 — where 80-90% of page views never reach
 * Laravel — depends on those pages staying static.
 */
export async function GET() {
  const user = await getCurrentUser();

  return NextResponse.json(
    { user },
    // Per-user and must never be cached, by us or by anything in between.
    { headers: { "Cache-Control": "no-store, private" } },
  );
}
