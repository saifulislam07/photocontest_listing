import { NextRequest } from "next/server";

import { apiData } from "@/lib/api-client";
import { errorResponse, sessionResponse } from "@/lib/auth-cookie";
import type { AuthSession } from "@/lib/types";

export async function POST(request: NextRequest) {
  try {
    const body = await request.json();

    const session = await apiData<AuthSession>("/auth/register", {
      method: "POST",
      body: { ...body, device_name: "web" },
    });

    return sessionResponse(session, 201);
  } catch (error) {
    return errorResponse(error);
  }
}
