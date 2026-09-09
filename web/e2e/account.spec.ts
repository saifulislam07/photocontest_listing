import { expect, test } from "@playwright/test";

import { SEEDED } from "./env";
import { form, goto, login } from "./helpers";

/**
 * The signed-in area. Every one of these routes 404'd until recently, so the
 * coverage here is deliberately about "the page exists and shows the right
 * user's data", not styling.
 */
test.describe("account area", () => {
  test.beforeEach(async ({ page }) => {
    await login(page, SEEDED.subscriber.email, SEEDED.subscriber.password);
  });

  test("dashboard shows the subscriber's own figures", async ({ page }) => {
    await expect(page.getByRole("heading", { name: /welcome back, demo/i })).toBeVisible();

    await expect(page.getByText("Links left today")).toBeVisible();
    await expect(page.getByText("Saved contests").first()).toBeVisible();
    await expect(page.getByText("Plan", { exact: true })).toBeVisible();
  });

  test("every account page is reachable from the nav", async ({ page }) => {
    for (const [label, url] of [
      ["Saved contests", /\/u\/favorites/],
      ["Subscription", /\/u\/subscriptions/],
      ["Profile", /\/u\/profile/],
      ["Dashboard", /\/u\/dashboard/],
    ] as const) {
      await page.getByRole("navigation", { name: "Account" }).getByRole("link", { name: label }).click();
      await expect(page).toHaveURL(url);
    }
  });

  test("a contest can be saved and removed again", async ({ page }) => {
    await goto(page, "/u/favorites");
    await expect(page.getByText(/haven't saved any contests/i)).toBeVisible();

    // Save one through the API relay, the same call the UI makes.
    await goto(page, "/contests");
    const slug = await page.locator("article a").first().getAttribute("href");
    const response = await page.request.post(`/api/favorites/${slug!.split("/").pop()}`);
    expect(response.ok()).toBeTruthy();

    await goto(page, "/u/favorites");
    await expect(page.locator("article").first()).toBeVisible();

    await page.getByRole("button", { name: /^remove /i }).first().click();

    await expect(page.getByText(/haven't saved any contests/i)).toBeVisible();
  });

  test("the subscription page shows the active plan and history", async ({ page }) => {
    await goto(page, "/u/subscriptions");

    await expect(page.getByText("Current plan")).toBeVisible();
    await expect(page.getByRole("heading", { name: "History" })).toBeVisible();
    await expect(page.getByRole("table")).toBeVisible();
  });

  test("the profile name can be changed", async ({ page }) => {
    await goto(page, "/u/profile");

    const name = `Demo Subscriber ${Date.now() % 1000}`;
    await form(page).getByLabel("Name").fill(name);
    await page.getByRole("button", { name: /save changes/i }).click();

    await expect(page.getByText("Profile saved.")).toBeVisible();

    await page.reload();
    await expect(form(page).getByLabel("Name")).toHaveValue(name);
  });

  test("a wrong current password is rejected on the field", async ({ page }) => {
    await goto(page, "/u/profile");

    await form(page).getByLabel("Current password").fill("not-the-password");
    await form(page).getByLabel("New password", { exact: true }).fill("newpassword123");
    await form(page).getByLabel("Confirm new password").fill("newpassword123");
    await page.getByRole("button", { name: /update password/i }).click();

    await expect(page.locator("#account-current_password-error")).toBeVisible();
  });

  test("account deletion asks for the password first", async ({ page }) => {
    await goto(page, "/u/profile");

    // Irreversible, so it is deliberately two steps with a password in between.
    await expect(form(page).getByLabel("Confirm with your password")).toBeHidden();

    await page.getByRole("button", { name: /delete my account/i }).click();

    await expect(form(page).getByLabel("Confirm with your password")).toBeVisible();
    await expect(page.getByRole("button", { name: /permanently delete/i })).toBeVisible();
  });

  test("account pages are never cached", async ({ page }) => {
    const response = await page.goto("/u/dashboard");

    // A cached per-user page served to someone else is the worst bug this
    // codebase could ship.
    expect(response?.headers()["cache-control"] ?? "").toMatch(/no-store|no-cache|private/);
  });
});
