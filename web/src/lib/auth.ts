import { cookies } from "next/headers";

import { apiData, ApiError } from "./api-client";
import { AUTH_COOKIE } from "./env";
import type { User } from "./types";

/**
 * Server-side session helpers (plan 4.1).
 *
 * The Sanctum token lives in an httpOnly cookie set by this app's own route
 * handlers, so JavaScript on the page can never read it and XSS cannot steal
 * it. Server Components read it here; the browser only ever sends the cookie.
 */

export async function getToken(): Promise<string | null> {
  const store = await cookies();

  return store.get(AUTH_COOKIE)?.value ?? null;
}

/**
 * The signed-in user, or null. Never throws: an expired or revoked token is a
 * logged-out visitor, not a broken page.
 */
export async function getCurrentUser(): Promise<User | null> {
  const token = await getToken();

  if (!token) return null;

  try {
    return await apiData<User>("/auth/me", { token });
  } catch (error) {
    if (error instanceof ApiError && error.isUnauthenticated) return null;

    throw error;
  }
}

export async function requireUser(): Promise<User> {
  const user = await getCurrentUser();

  if (!user) {
    throw new Error("UNAUTHENTICATED");
  }

  return user;
}
