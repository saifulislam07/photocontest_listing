import { NextRequest } from "next/server";

import { apiData } from "@/lib/api-client";
import { errorResponse, sessionResponse } from "@/lib/auth-cookie";
import type { AuthSession } from "@/lib/types";

/**
 * Server-side login. The token never reaches the browser as a readable value —
 * it goes straight into an httpOnly cookie (plan 4.1).
 */
export async function POST(request: NextRequest) {
  try {
    const body = await request.json();

    const session = await apiData<AuthSession>("/auth/login", {
      method: "POST",
      body: { ...body, device_name: "web" },
    });

    return sessionResponse(session);
  } catch (error) {
    return errorResponse(error);
  }
}
