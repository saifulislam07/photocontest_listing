import { NextRequest, NextResponse } from "next/server";

import { apiData } from "@/lib/api-client";
import { errorResponse } from "@/lib/auth-cookie";

export async function POST(request: NextRequest) {
  try {
    const body = await request.json();

    await apiData("/auth/forgot-password", { method: "POST", body });

    return NextResponse.json({ ok: true });
  } catch (error) {
    return errorResponse(error);
  }
}
