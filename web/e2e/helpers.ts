import { expect, type Page } from "@playwright/test";

/**
 * Wait until the client bundle is actually running.
 *
 * Playwright's auto-waiting only proves an element is in the DOM, not that
 * React has hydrated. Clicking a submit button before hydration triggers the
 * browser's *native* form submission instead of the JS handler — which is how
 * the forms ended up with method="post": a native GET would have put the
 * password in the URL.
 *
 * UserMenu renders nothing until useSession() resolves, so its auth control
 * appearing is a genuine signal that client JS has run.
 */
export async function waitForHydration(page: Page) {
  const header = page.getByRole("banner");

  await expect(
    header.getByRole("link", { name: /^log in$/i }).or(header.getByRole("button")),
  ).toBeVisible();
}

export async function goto(page: Page, path: string) {
  await page.goto(path);
  await waitForHydration(page);
}

/** Fields scoped to <main>: the footer has its own "Email address" input. */
export function form(page: Page) {
  return page.getByRole("main");
}

export async function login(page: Page, email: string, password: string) {
  await goto(page, "/login");

  await form(page).getByLabel("Email", { exact: true }).fill(email);
  await form(page).getByLabel("Password", { exact: true }).fill(password);
  await page.getByRole("button", { name: /^log in$/i }).click();

  await expect(page).toHaveURL(/\/u\/dashboard/);
}

export async function register(
  page: Page,
  prefix: string,
): Promise<string> {
  const email = `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}@example.com`;

  await goto(page, "/register");

  await form(page).getByLabel("Name").fill("E2E Tester");
  await form(page).getByLabel("Email", { exact: true }).fill(email);
  await form(page).getByLabel("Password", { exact: true }).fill("password123");
  await form(page).getByLabel("Confirm password").fill("password123");
  await page.getByRole("button", { name: /create account/i }).click();

  await expect(page).toHaveURL(/\/u\/dashboard/);

  return email;
}
