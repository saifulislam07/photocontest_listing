import { apiData } from "@/lib/api-client";
import { clearSession } from "@/lib/auth-cookie";
import { getToken } from "@/lib/auth";

/**
 * Revoke the token server-side, then drop the cookie.
 *
 * The cookie is cleared even if the API call fails: a token the browser can no
 * longer send is already useless to it, and leaving the cookie in place would
 * strand the user in a half-logged-in state.
 */
export async function POST() {
  const token = await getToken();

  if (token) {
    try {
      await apiData("/auth/logout", { method: "POST", token });
    } catch {
      // Already expired or revoked — nothing left to revoke.
    }
  }

  return clearSession();
}
