import { NextResponse } from "next/server";

import { apiDataOrNull } from "@/lib/api-client";
import { getToken } from "@/lib/auth";
import type { LinkAccess } from "@/lib/types";

/**
 * The viewer's remaining daily link quota.
 *
 * Per-user, so it can never live in a cached page. Fetching it from the client
 * is what lets the contest detail page around it stay static (plan 5.1).
 */
export async function GET() {
  const token = await getToken();

  const access = token
    ? await apiDataOrNull<LinkAccess>("/link-view-status", { token })
    : null;

  return NextResponse.json(
    { access },
    { headers: { "Cache-Control": "no-store, private" } },
  );
}
