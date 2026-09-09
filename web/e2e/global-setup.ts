import { execFileSync } from "node:child_process";
import fs from "node:fs";

import { API_ENV, E2E_DATABASE, REPO_ROOT } from "./env";

/**
 * Builds a fresh database before the browsers start.
 *
 * Runs before Playwright's webServers, so the API boots against a schema that
 * already exists and a known set of fixtures.
 */
export default function globalSetup() {
  // Start from empty every run: a suite that registers users and saves
  // favourites is not idempotent, and leftovers make failures unreproducible.
  fs.rmSync(E2E_DATABASE, { force: true });
  fs.writeFileSync(E2E_DATABASE, "");

  const env = { ...process.env, ...API_ENV };

  execFileSync("php", ["artisan", "migrate:fresh", "--seed", "--force"], {
    cwd: REPO_ROOT,
    env,
    stdio: "inherit",
  });

  /*
   * The cache outlives the database, and that matters here: the daily link
   * quota lives in the cache keyed by user id. migrate:fresh recycles ids, so
   * a new user in this run would inherit the previous run's counter and start
   * out of quota. Resetting the database without the cache leaves the app in a
   * state that cannot occur in production.
   */
  execFileSync("php", ["artisan", "cache:clear"], {
    cwd: REPO_ROOT,
    env,
    stdio: "inherit",
  });
}
