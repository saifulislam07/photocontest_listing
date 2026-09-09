import { NextRequest, NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";
import { clearSession } from "@/lib/auth-cookie";

/**
 * Deleting the account also has to drop the session cookie — the token it
 * holds now points at a user that no longer exists.
 */
export async function DELETE(request: NextRequest) {
  const token = await getToken();

  if (!token) {
    return NextResponse.json(
      { status: false, code: "UNAUTHENTICATED", message: "Please sign in." },
      { status: 401 },
    );
  }

  try {
    const body = await request.json();
    await apiFetch("/auth/account", { method: "DELETE", body, token });

    return clearSession({ status: true });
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
