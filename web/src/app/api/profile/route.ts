import { NextRequest, NextResponse } from "next/server";

import { ApiError, apiFetch } from "@/lib/api-client";
import { getToken } from "@/lib/auth";

export async function PATCH(request: NextRequest) {
  const token = await getToken();

  if (!token) {
    return NextResponse.json(
      { status: false, code: "UNAUTHENTICATED", message: "Please sign in." },
      { status: 401 },
    );
  }

  try {
    const body = await request.json();
    const { data } = await apiFetch("/auth/profile", { method: "PATCH", body, token });

    return NextResponse.json({ status: true, data });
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
