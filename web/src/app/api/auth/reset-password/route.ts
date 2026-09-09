import { NextRequest, NextResponse } from "next/server";

import { apiData } from "@/lib/api-client";
import { errorResponse } from "@/lib/auth-cookie";

/**
 * Completing a reset does not sign anyone in — Laravel revokes every existing
 * token, so the user logs in fresh afterwards. Nothing to put in a cookie.
 */
export async function POST(request: NextRequest) {
  try {
    const body = await request.json();

    await apiData("/auth/reset-password", { method: "POST", body });

    return NextResponse.json({ ok: true });
  } catch (error) {
    return errorResponse(error);
  }
}
