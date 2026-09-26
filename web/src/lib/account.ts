import { redirect } from "next/navigation";

import { apiDataOrNull, apiFetch, ApiError } from "./api-client";
import { getToken } from "./auth";
import type {
  Contest,
  LinkAccess,
  User,
  UserSubscription,
} from "./types";

/**
 * Data for the signed-in area.
 *
 * These pages are per-user and therefore dynamic by nature — reading the
 * cookie here costs nothing, unlike in the public pages where it would break
 * static rendering (plan 5.1).
 */

/** Sends a signed-out visitor to log in and come back. */
export async function requireToken(returnTo: string): Promise<string> {
  const token = await getToken();

  if (!token) {
    redirect(`/login?next=${encodeURIComponent(returnTo)}`);
  }

  return token;
}

export async function getProfile(token: string): Promise<User | null> {
  return apiDataOrNull<User>("/user/profile", { token });
}

export async function getLinkAccess(token: string): Promise<LinkAccess | null> {
  return apiDataOrNull<LinkAccess>("/link-view-status", { token });
}

export async function getFavorites(token: string, page = 1) {
  try {
    return await apiFetch<Contest[]>("/favorites", { token, query: { page } });
  } catch (error) {
    // An expired token mid-session should send the user to log in, not show a
    // crash page.
    if (error instanceof ApiError && error.isUnauthenticated) {
      redirect("/login?next=/u/favorites");
    }

    throw error;
  }
}

export async function getViewedContests(token: string) {
  return apiDataOrNull<Contest[]>("/user/viewed-contests", { token });
}

export async function getActiveSubscription(token: string) {
  return apiDataOrNull<UserSubscription>("/subscriptions/active", { token });
}

/** A plan the member picked that is still waiting for payment. */
export async function getPendingSubscription(token: string) {
  return apiDataOrNull<UserSubscription>("/subscriptions/pending", { token });
}

export async function getSubscriptionHistory(token: string) {
  try {
    return await apiFetch<UserSubscription[]>("/subscriptions/history", { token });
  } catch {
    return { data: [], meta: {} };
  }
}
