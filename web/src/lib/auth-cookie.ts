import { NextResponse } from "next/server";

import { ApiError } from "./api-client";
import { AUTH_COOKIE } from "./env";
import type { AuthSession } from "./types";

/**
 * The cookie relay itself (plan 4.1).
 *
 * Laravel hands out a bearer token. Rather than returning it to the browser —
 * where any injected script could read it — the route handlers store it in an
 * httpOnly cookie and return only the user object.
 */

export function sessionResponse(session: AuthSession, status = 200) {
  const response = NextResponse.json({ user: session.user }, { status });

  response.cookies.set({
    name: AUTH_COOKIE,
    value: session.access_token,
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    // Match the token's own lifetime so the cookie cannot outlive it.
    expires: session.expires_at ? new Date(session.expires_at) : undefined,
  });

  return response;
}

export function clearSession(body: unknown = { ok: true }, status = 200) {
  const response = NextResponse.json(body, { status });

  response.cookies.set({
    name: AUTH_COOKIE,
    value: "",
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: 0,
  });

  return response;
}

/**
 * Passes a Laravel error through unchanged — same status, same `code`, same
 * field errors — so the form can map 422s onto its inputs exactly as it would
 * when talking to the API directly.
 */
export function errorResponse(error: unknown) {
  if (error instanceof ApiError) {
    return NextResponse.json(
      {
        status: false,
        message: error.message,
        code: error.code,
        errors: error.errors,
      },
      { status: error.status },
    );
  }

  return NextResponse.json(
    { status: false, message: "Something went wrong.", code: "SERVER_ERROR", errors: {} },
    { status: 500 },
  );
}
