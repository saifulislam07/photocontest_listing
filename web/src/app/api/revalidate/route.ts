import { revalidateTag } from "next/cache";
import { NextRequest, NextResponse } from "next/server";

import { env } from "@/lib/env";

/**
 * On-demand revalidation (plan 5.1).
 *
 * Contest pages are cached for an hour. When an editor publishes or edits one,
 * Laravel calls this endpoint so the affected page is purged immediately
 * instead of showing stale content for up to an hour. With half a million
 * contests, purging by tag is the only workable granularity.
 *
 *   POST /api/revalidate
 *   { "secret": "...", "tags": ["contest:nordic-light-2026", "contests"] }
 */
export async function POST(request: NextRequest) {
  if (!env.revalidateSecret) {
    return NextResponse.json(
      { ok: false, message: "Revalidation is not configured." },
      { status: 503 },
    );
  }

  const body = await request.json().catch(() => null);
  const secret = body?.secret ?? request.headers.get("x-revalidate-secret");

  if (secret !== env.revalidateSecret) {
    // Deliberately vague: this endpoint is public, and a precise error would
    // confirm the secret's format to whoever is probing.
    return NextResponse.json({ ok: false }, { status: 401 });
  }

  const tags: string[] = Array.isArray(body?.tags) ? body.tags : [];

  if (tags.length === 0) {
    return NextResponse.json(
      { ok: false, message: "No tags given." },
      { status: 422 },
    );
  }

  for (const tag of tags) {
    // expire: 0, not "max". "max" is stale-while-revalidate: the next visitor
    // is still served the old page while a new one builds, so a contest an
    // editor just deleted kept showing. An admin change must take effect on
    // the very next request.
    revalidateTag(tag, { expire: 0 });
  }

  return NextResponse.json({ ok: true, revalidated: tags });
}
