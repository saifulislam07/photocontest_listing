import { NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";
import type { UserSubscription } from "@/lib/types";

/**
 * Relay for choosing a plan (plan 4.1).
 *
 * The token lives in an httpOnly cookie, so the pricing page cannot call
 * Laravel directly. This reads the cookie server-side and forwards the call.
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
    const { data } = await apiFetch<UserSubscription>(`/packages/${slug}/subscribe`, {
      method: "POST",
      token,
    });

    return NextResponse.json({ status: true, data }, { status: 201 });
  } catch (error) {
    if (error instanceof ApiError) {
      return NextResponse.json(
        { status: false, code: error.code, message: error.message },
        { status: error.status },
      );
    }

    return NextResponse.json(
      { status: false, code: "SERVER_ERROR", message: "Something went wrong." },
      { status: 500 },
    );
  }
}
