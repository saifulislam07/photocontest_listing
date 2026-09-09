import { defineConfig, devices } from "@playwright/test";

import { API_ENV, API_PORT, API_URL, REPO_ROOT, WEB_PORT, WEB_URL } from "./e2e/env";

/**
 * End-to-end suite (plan Phase 1).
 *
 * Drives the real Next app against the real Laravel API. Everything this
 * covers — the httpOnly cookie relay, the paywall, the signed-in area — lives
 * in the seam between the two, which is exactly what unit tests on either side
 * cannot reach.
 */
export default defineConfig({
  testDir: "./e2e",
  globalSetup: "./e2e/global-setup.ts",

  // The suite shares one database, so tests that write must not interleave.
  fullyParallel: false,
  workers: 1,

  forbidOnly: Boolean(process.env.CI),
  retries: process.env.CI ? 1 : 0,
  timeout: 30_000,
  expect: { timeout: 10_000 },

  reporter: process.env.CI ? [["github"], ["html", { open: "never" }]] : [["list"]],

  use: {
    baseURL: WEB_URL,
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
    video: "off",
  },

  projects: [{ name: "chromium", use: { ...devices["Desktop Chrome"] } }],

  webServer: [
    {
      // --no-reload keeps the worker count honest and the process quiet.
      command: `php artisan serve --host=127.0.0.1 --port=${API_PORT} --no-reload`,
      cwd: REPO_ROOT,
      url: `${API_URL}/up`,
      env: API_ENV,
      reuseExistingServer: !process.env.CI,
      timeout: 60_000,
      stdout: "ignore",
      stderr: "pipe",
    },
    {
      // dev rather than a production build: the build needs the API already
      // running, and CI verifies `next build` as its own step.
      command: `npx next dev --port ${WEB_PORT}`,
      url: WEB_URL,
      env: {
        NEXT_PUBLIC_API_URL: API_URL,
        NEXT_PUBLIC_SITE_URL: WEB_URL,
        NEXT_PUBLIC_SITE_NAME: "Photo Contests",
      },
      reuseExistingServer: !process.env.CI,
      timeout: 120_000,
      stdout: "ignore",
      stderr: "pipe",
    },
  ],
});
