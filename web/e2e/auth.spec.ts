import { expect, test } from "@playwright/test";

import { SEEDED } from "./env";
import { form, goto, login, register } from "./helpers";

/**
 * The cookie relay (plan 4.1). The point of routing login through this app's
 * own handler is that the Sanctum token never becomes readable by script; if
 * that stops being true the whole design is pointless, so it is asserted here
 * directly rather than inferred.
 */
test.describe("authentication", () => {
  test("registering signs the user in and lands on the dashboard", async ({ page }) => {
    await register(page, "e2e-register");

    // This is the journey that was a 404 before the signed-in area existed.
    await expect(page.getByRole("heading", { name: /welcome back/i })).toBeVisible();
  });

  test("credentials never reach the URL, even before hydration", async ({ page }) => {
    // A native submit fires if the button is clicked before React takes over.
    // With method="post" that can no longer put a password in the query string.
    await page.goto("/login");

    const method = await page.locator("main form").getAttribute("method");
    expect(method?.toLowerCase()).toBe("post");
  });

  test("the session token is not readable from JavaScript", async ({ page, context }) => {
    await login(page, SEEDED.subscriber.email, SEEDED.subscriber.password);

    // The cookie exists...
    const cookies = await context.cookies();
    const token = cookies.find((cookie) => cookie.name === "pc_token");
    expect(token).toBeTruthy();
    expect(token!.httpOnly).toBe(true);
    expect(token!.sameSite).toBe("Lax");

    // ...but script cannot see it, which is the entire reason for the relay.
    const visibleToScript = await page.evaluate(() => document.cookie);
    expect(visibleToScript).not.toContain("pc_token");
  });

  test("the login response body carries no token", async ({ page }) => {
    const bodies: string[] = [];

    page.on("response", async (response) => {
      if (response.url().includes("/api/auth/login")) {
        bodies.push(await response.text().catch(() => ""));
      }
    });

    await login(page, SEEDED.subscriber.email, SEEDED.subscriber.password);

    expect(bodies.length).toBeGreaterThan(0);
    for (const body of bodies) {
      expect(body).not.toContain("access_token");
      expect(body).toContain("user");
    }
  });

  test("wrong credentials show the error inline", async ({ page }) => {
    await goto(page, "/login");

    await form(page).getByLabel("Email", { exact: true }).fill(SEEDED.subscriber.email);
    await form(page).getByLabel("Password", { exact: true }).fill("definitely-not-the-password");
    await page.getByRole("button", { name: /^log in$/i }).click();

    // Laravel reports bad credentials as a field error on `email`, so it lands
    // on the input rather than as a form-level banner.
    await expect(form(page).getByLabel("Email", { exact: true })).toHaveAttribute(
      "aria-invalid",
      "true",
    );
    await expect(page.locator("#field-email-error")).toBeVisible();
    await expect(page).toHaveURL(/\/login/);
  });

  test("field errors from the API map onto the inputs", async ({ page }) => {
    await goto(page, "/register");

    await form(page).getByLabel("Name").fill("Duplicate");
    await form(page).getByLabel("Email", { exact: true }).fill(SEEDED.subscriber.email);
    await form(page).getByLabel("Password", { exact: true }).fill("password123");
    await form(page).getByLabel("Confirm password").fill("password123");
    await page.getByRole("button", { name: /create account/i }).click();

    // Laravel's 422 `errors` object drives the field, not a generic banner.
    await expect(form(page).getByLabel("Email", { exact: true })).toHaveAttribute(
      "aria-invalid",
      "true",
    );
    await expect(page.locator("#field-email-error")).toBeVisible();
  });

  test("?next= brings the user back where they started", async ({ page }) => {
    await goto(page, "/login?next=%2Fcontests");

    await form(page).getByLabel("Email", { exact: true }).fill(SEEDED.subscriber.email);
    await form(page).getByLabel("Password", { exact: true }).fill(SEEDED.subscriber.password);
    await page.getByRole("button", { name: /^log in$/i }).click();

    await expect(page).toHaveURL(/\/contests$/);
  });

  test("logging out clears the cookie and the header", async ({ page, context }) => {
    await login(page, SEEDED.subscriber.email, SEEDED.subscriber.password);

    // The account button carries the user's first name; waiting for it also
    // proves the header re-rendered into its signed-in state.
    const accountButton = page.getByRole("banner").getByRole("button", { name: /demo/i });
    await expect(accountButton).toBeVisible();
    await accountButton.click();

    await page.getByRole("menuitem", { name: /log out/i }).click();

    await expect(page.getByRole("banner").getByRole("link", { name: /^log in$/i })).toBeVisible();

    const cookies = await context.cookies();
    expect(cookies.find((cookie) => cookie.name === "pc_token")?.value ?? "").toBe("");
  });

  test("signed-out visitors cannot reach the dashboard", async ({ page }) => {
    await page.goto("/u/dashboard");

    await expect(page).toHaveURL(/\/login\?next=/);
  });

  test("forgot password never reveals whether an address exists", async ({ page }) => {
    await goto(page, "/forgot-password");

    await form(page).getByLabel("Email", { exact: true }).fill("definitely-not-a-user@example.com");
    await page.getByRole("button", { name: /send reset link/i }).click();

    await expect(page.getByRole("heading", { name: /check your inbox/i })).toBeVisible();
  });
});
