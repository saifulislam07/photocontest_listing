import { NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";
import type { UnlockedLink } from "@/lib/types";

/**
 * Relay for the unlock call (plan 4.1).
 *
 * The token lives in an httpOnly cookie, so the browser cannot attach a bearer
 * header itself. This handler reads the cookie server-side and forwards the
 * call, then passes Laravel's status and error code straight back — the 402
 * paywall response in particular has to reach the client intact.
 */
export async function POST(
  _request: Request,
  { params }: { params: Promise<{ slug: string }> },
) {
  const { slug } = await params;
  const token = await getToken();

  if (!token) {
    return NextResponse.json(
      { status: false, code: "UNAUTHENTICATED", message: "Please sign in." },
      { status: 401 },
    );
  }

  try {
    const { data } = await apiFetch<UnlockedLink>(`/contests/${slug}/unlock-link`, {
      method: "POST",
      token,
    });

    return NextResponse.json({ status: true, data });
  } catch (error) {
    if (error instanceof ApiError) {
      return NextResponse.json(
        {
          status: false,
          code: error.code,
          message: error.message,
          // Carries the remaining-quota payload on a 402.
          data: error.data,
        },
        { status: error.status },
      );
    }

    return NextResponse.json(
      { status: false, code: "SERVER_ERROR", message: "Something went wrong." },
      { status: 500 },
    );
  }
}
