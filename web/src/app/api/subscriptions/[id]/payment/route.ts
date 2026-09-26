import { NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";
import type { UserSubscription } from "@/lib/types";

/**
 * Relay for reporting a plan payment (plan 4.1): the token is in an httpOnly
 * cookie, so the form posts here and this forwards it to Laravel.
 */
export async function POST(
  request: Request,
  { params }: { params: Promise<{ id: string }> },
) {
  const { id } = await params;
  const token = await getToken();

  if (!token) {
    return NextResponse.json(
      { status: false, code: "UNAUTHENTICATED", message: "Please sign in." },
      { status: 401 },
    );
  }

  const body = await request.json().catch(() => ({}));

  try {
    const { data } = await apiFetch<UserSubscription>(
      `/subscriptions/${encodeURIComponent(id)}/payment`,
      {
        method: "POST",
        token,
        body: { method: body?.method, transaction_id: body?.transaction_id },
      },
    );

    return NextResponse.json({ status: true, data }, { status: 201 });
  } catch (error) {
    if (error instanceof ApiError) {
      return NextResponse.json(
        { status: false, code: error.code, message: error.message, errors: error.errors },
        { status: error.status },
      );
    }

    return NextResponse.json(
      { status: false, code: "SERVER_ERROR", message: "Something went wrong." },
      { status: 500 },
    );
  }
}
