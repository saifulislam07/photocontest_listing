import { expect, test, type Page } from "@playwright/test";

import { SEEDED } from "./env";
import { goto, login, register, waitForHydration } from "./helpers";

async function contestSlugs(page: Page, count: number): Promise<string[]> {
  await goto(page, "/contests");
  const hrefs = await page.locator("article a").evaluateAll((links) =>
    links.map((link) => (link as HTMLAnchorElement).getAttribute("href") ?? ""),
  );

  const slugs = hrefs
    .filter((href) => href.startsWith("/contests/"))
    .map((href) => href.replace("/contests/", ""));

  expect(slugs.length).toBeGreaterThanOrEqual(count);

  return slugs.slice(0, count);
}

/**
 * The paywall is where the product makes money, and it is the one flow that
 * spans every layer: quota accounting in Laravel, the 402 envelope, the relay
 * that carries the httpOnly token, and the client state machine.
 */
test.describe("submission link paywall", () => {
  test("a signed-out visitor is asked to sign in, not shown the link", async ({ page }) => {
    await goto(page, "/contests");
    await page.locator("article a").first().click();

    await page.getByRole("button", { name: /show submission link/i }).click();

    await expect(page.getByText(/sign in to open the submission link/i)).toBeVisible();
    await expect(page.getByRole("link", { name: /go to the contest site/i })).toBeHidden();
  });

  test("a signed-in user gets the link and spends quota", async ({ page }) => {
    await register(page, "e2e-paywall");
    const [slug] = await contestSlugs(page, 1);

    await goto(page, `/contests/${slug}`);
    await expect(page.getByText(/free links left today/i)).toBeVisible();

    await page.getByRole("button", { name: /show submission link/i }).click();

    await expect(page.getByText(/submission link unlocked/i)).toBeVisible();
    const link = page.getByRole("link", { name: /go to the contest site/i });
    await expect(link).toBeVisible();
    await expect(link).toHaveAttribute("rel", /nofollow/);

    // Seeded limit is 2, so one view leaves one.
    await expect(page.getByText(`1 of ${SEEDED.freeDailyLimit} free links left today`)).toBeVisible();
  });

  test("re-opening the same contest does not cost another view", async ({ page }) => {
    await register(page, "e2e-paywall");
    const [slug] = await contestSlugs(page, 1);

    await goto(page, `/contests/${slug}`);
    await page.getByRole("button", { name: /show submission link/i }).click();
    await expect(page.getByText(/submission link unlocked/i)).toBeVisible();

    // A user who already paid for this link must not be locked out of it.
    await page.reload();
    await waitForHydration(page);
    await page.getByRole("button", { name: /show submission link/i }).click();
    await expect(page.getByText(/submission link unlocked/i)).toBeVisible();

    await expect(page.getByText(`1 of ${SEEDED.freeDailyLimit} free links left today`)).toBeVisible();
  });

  test("exhausting the daily limit shows the paywall, not an error", async ({ page }) => {
    await register(page, "e2e-paywall");
    const slugs = await contestSlugs(page, SEEDED.freeDailyLimit + 1);

    for (const slug of slugs.slice(0, SEEDED.freeDailyLimit)) {
      await goto(page, `/contests/${slug}`);
      await page.getByRole("button", { name: /show submission link/i }).click();
      await expect(page.getByText(/submission link unlocked/i)).toBeVisible();
    }

    await goto(page, `/contests/${slugs[SEEDED.freeDailyLimit]}`);
    await page.getByRole("button", { name: /show submission link/i }).click();

    // A 402 is a sales moment, not a failure: it must route to pricing.
    await expect(page.getByText(/daily limit reached/i)).toBeVisible();
    await expect(page.getByRole("link", { name: /see subscription plans/i })).toBeVisible();
    await expect(page.getByRole("link", { name: /go to the contest site/i })).toBeHidden();
  });

  test("a subscriber with unlimited access is never paywalled", async ({ page }) => {
    await login(page, SEEDED.subscriber.email, SEEDED.subscriber.password);

    const slugs = await contestSlugs(page, SEEDED.freeDailyLimit + 1);

    for (const slug of slugs) {
      await goto(page, `/contests/${slug}`);
      await page.getByRole("button", { name: /show submission link/i }).click();
      await expect(page.getByText(/submission link unlocked/i)).toBeVisible();
    }
  });

  test("the unlock relay refuses an unauthenticated call", async ({ request }) => {
    const response = await request.post("/api/contests/anything/unlock");

    expect(response.status()).toBe(401);
    expect((await response.json()).code).toBe("UNAUTHENTICATED");
  });
});
