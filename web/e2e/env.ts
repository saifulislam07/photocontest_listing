import path from "node:path";

/**
 * Shared configuration for the end-to-end run.
 *
 * The suite drives the real Laravel API, not a mock — the things most likely
 * to break (the cookie relay, the paywall, envelope shapes) live exactly in
 * the seam between the two, which a mock would paper over.
 */

/** Repo root, one level above web/. */
export const REPO_ROOT = path.resolve(__dirname, "..", "..");

/**
 * A throwaway sqlite file, recreated for every run. The suite writes real
 * rows — registering users, saving favourites — and must never do that to a
 * developer's MySQL database.
 */
export const E2E_DATABASE = path.join(REPO_ROOT, "database", "e2e.sqlite");

export const API_PORT = 8899;
export const WEB_PORT = 3100;
export const API_URL = `http://127.0.0.1:${API_PORT}`;
export const WEB_URL = `http://127.0.0.1:${WEB_PORT}`;

/**
 * Laravel reads real environment variables in preference to .env (phpdotenv
 * runs immutable), so these override whatever the developer has configured.
 *
 * No Redis: the queue is synchronous and the cache is on disk, so the suite
 * runs anywhere without extra services.
 */
export const API_ENV: Record<string, string> = {
  APP_ENV: "testing",
  APP_DEBUG: "true",
  DB_CONNECTION: "sqlite",
  DB_DATABASE: E2E_DATABASE,
  DB_READ_HOSTS: "",
  CACHE_STORE: "file",
  QUEUE_CONNECTION: "sync",
  SESSION_DRIVER: "file",
  MAIL_MAILER: "log",
  TELEMETRY_BUFFER_DRIVER: "sync",
  API_LOG_SAMPLE_RATE: "1",
  FRONTEND_URL: WEB_URL,
  CORS_ALLOWED_ORIGINS: WEB_URL,
  // The suite must not purge the cache of a dev server running on :3000.
  WEB_REVALIDATE_URL: "",
  WEB_REVALIDATE_SECRET: "",

  /*
   * The suite signs in far more often than a person would, and the real
   * 5-per-minute credential throttle would start rejecting it partway
   * through. The throttle has its own coverage in the PHP feature tests
   * (PasswordResetTest, AuthEndpointsTest), so re-testing it here would only
   * make this suite flaky.
   */
  RATE_LIMIT_AUTH: "500",
  RATE_LIMIT_GUEST: "5000",
  RATE_LIMIT_USER: "5000",
  RATE_LIMIT_SUBMISSIONS: "500",
};

/** Accounts created by PlatformDemoSeeder. */
export const SEEDED = {
  subscriber: { email: "subscriber@photocontests.test", password: "password" },
  admin: { email: "admin@photocontests.test", password: "password" },
  /** Seeded value of daily_free_link_view_limit. */
  freeDailyLimit: 2,
} as const;
