import { NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";

/**
 * Save / unsave a contest.
 *
 * A named relay rather than a generic proxy: the token is in an httpOnly
 * cookie specifically so injected script cannot use it, and an open
 * pass-through to the API would hand that capability straight back.
 */
async function relay(
  method: "POST" | "DELETE",
  params: Promise<{ slug: string }>,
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
    await apiFetch(`/favorites/${slug}`, { method, token });

    return NextResponse.json({ status: true });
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

export function POST(_request: Request, { params }: { params: Promise<{ slug: string }> }) {
  return relay("POST", params);
}

export function DELETE(_request: Request, { params }: { params: Promise<{ slug: string }> }) {
  return relay("DELETE", params);
}
