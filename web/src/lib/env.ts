/**
 * Environment configuration, validated once at module load.
 *
 * A missing API URL should fail the build with a clear message, not surface
 * later as a fetch to "undefined/api/v1/contests".
 */

function required(name: string, value: string | undefined): string {
  if (!value) {
    throw new Error(
      `Missing environment variable ${name}. Copy .env.example to .env.local and fill it in.`,
    );
  }

  return value.replace(/\/+$/, "");
}

export const env = {
  /** Laravel API origin, e.g. http://localhost:8000 */
  apiUrl: required("NEXT_PUBLIC_API_URL", process.env.NEXT_PUBLIC_API_URL),

  /** This app's own public origin, used for canonical URLs and sitemaps. */
  siteUrl: required("NEXT_PUBLIC_SITE_URL", process.env.NEXT_PUBLIC_SITE_URL),

  siteName: process.env.NEXT_PUBLIC_SITE_NAME ?? "Photo Contests",

  /**
   * Shared secret for on-demand revalidation (plan 5.1): Laravel calls
   * /api/revalidate when a contest is published so the cached page is purged
   * instead of waiting out its hour. Optional — without it that route is off.
   */
  revalidateSecret: process.env.REVALIDATE_SECRET ?? "",
} as const;

/** Name of the httpOnly cookie holding the Sanctum token (plan 4.1). */
export const AUTH_COOKIE = "pc_token";
