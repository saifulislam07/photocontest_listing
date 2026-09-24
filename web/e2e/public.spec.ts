import { expect, test } from "@playwright/test";

import { form, goto } from "./helpers";

async function robotsDirectives(page: import("@playwright/test").Page) {
  return page.locator('meta[name="robots"]').evaluateAll((tags) =>
    tags.map((tag) => tag.getAttribute("content") ?? ""),
  );
}

/**
 * Next emits its own robots tag alongside the one from generateMetadata, so
 * there can be several. Asserting on all of them is both stricter than picking
 * the first and immune to how many there happen to be.
 */
async function expectNoindex(page: import("@playwright/test").Page) {
  const directives = await robotsDirectives(page);

  expect(directives.length).toBeGreaterThan(0);
  expect(directives.every((value) => value.includes("noindex"))).toBe(true);
}

/**
 * The pages Google sees. These carry the organic traffic the whole product
 * depends on, so the assertions are about markup and metadata, not just
 * "the page loaded".
 */
test.describe("public site", () => {
  test("home renders contests from the API", async ({ page }) => {
    await page.goto("/");

    await expect(
      page.getByRole("heading", { name: /every photography contest/i }),
    ).toBeVisible();

    // Seeded contests must actually reach the page; an empty grid here means
    // the API call failed and degraded silently.
    await expect(
      page.getByRole("heading", { level: 2, name: /closing soon|latest open calls/i }),
    ).toBeVisible();
    await expect(page.locator("article").first()).toBeVisible();
  });

  test("listing filters by search term through the URL", async ({ page }) => {
    await goto(page, "/contests");
    await expect(page.locator("article").first()).toBeVisible();

    await form(page).getByLabel("Search contests").fill("documentary");
    await form(page).getByLabel("Search contests").press("Enter");

    // Filter state lives in the URL so the view is shareable and indexable.
    await expect(page).toHaveURL(/q=documentary/);
    await expect(page.getByRole("heading", { name: /Search: documentary/i })).toBeVisible();
  });

  test("clearing a filter returns to the unfiltered listing", async ({ page }) => {
    await goto(page, "/contests?q=documentary");

    await page.getByRole("button", { name: /clear 1 filter/i }).click();

    await expect(page).toHaveURL(/\/contests$/);
  });

  test("deep offset pages are refused rather than scanning the table", async ({ page }) => {
    // The API caps offset paging so MySQL never skips hundreds of thousands of
    // rows. The app enforces the same cap, so a crawler walking past it gets a
    // real 404 rather than an empty page that reads as a soft 404.
    await page.goto("/contests?page=1001");

    await expect(page.getByRole("heading", { name: /couldn't find that page/i })).toBeVisible();
  });

  test("contest detail carries its SEO payload", async ({ page }) => {
    await page.goto("/contests");
    const firstContest = page.locator("article a").first();
    const title = (await firstContest.textContent())?.trim();
    await firstContest.click();

    await expect(page.getByRole("heading", { level: 1, name: title! })).toBeVisible();

    // Event schema is what earns the rich result in search.
    const jsonLd = await page.locator('script[type="application/ld+json"]').textContent();
    const schema = JSON.parse(jsonLd!);
    expect(schema["@type"]).toBe("Event");
    expect(schema.name).toBe(title);
    expect(schema.offers).toBeTruthy();

    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
      "href",
      new RegExp(`/contests/${page.url().split("/").pop()}`),
    );
  });

  test("the submission link never appears in the page source", async ({ page }) => {
    await page.goto("/contests");
    await page.locator("article a").first().click();

    const html = await page.content();

    // The link is the product. If it leaks into the HTML — including the
    // JSON-LD — the paywall is decoration.
    expect(html).not.toContain("submission_url");
    await expect(page.getByRole("button", { name: /show submission link/i })).toBeVisible();
  });

  test("an unknown contest shows the not-found page and is not indexable", async ({ page }) => {
    await page.goto("/contests/no-such-contest-exists");

    await expect(page.getByRole("heading", { name: /couldn't find that page/i })).toBeVisible();

    // notFound() responds 200 in Next 16 whatever the rendering mode (measured
    // — see README), so the robots tag is what actually keeps junk URLs out of
    // the index. If it ever regresses, every bad slug becomes indexable.
    await expectNoindex(page);
  });

  test("an out-of-range listing page is not indexable either", async ({ page }) => {
    await page.goto("/contests?page=1001");

    await expectNoindex(page);
  });

  test("a real listing page stays indexable", async ({ page }) => {
    await page.goto("/contests");

    const directives = await robotsDirectives(page);
    expect(directives.length).toBeGreaterThan(0);
    expect(directives.every((value) => value.startsWith("index"))).toBe(true);
  });

  test("filtered listings point back at the canonical listing", async ({ page }) => {
    // Otherwise every combination of ?q= and ?category_id= is its own indexable
    // URL, and the index fills with near-duplicates.
    await page.goto("/contests?q=documentary&category_id=1");

    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute(
      "href",
      /\/contests$/,
    );
  });

  test("contest detail exposes a generated social card", async ({ page, request }) => {
    await page.goto("/contests");
    const href = await page.locator("article a").first().getAttribute("href");

    const response = await request.get(`${href}/opengraph-image`);

    expect(response.ok()).toBeTruthy();
    expect(response.headers()["content-type"]).toContain("image/png");
    // Satori fails silently into an empty body when a layout rule is broken,
    // so size is the assertion that actually catches a broken card.
    expect((await response.body()).byteLength).toBeGreaterThan(10_000);
  });

  test("free and paid listings split by entry fee", async ({ page }) => {
    await page.goto("/contests/free");
    await expect(page.getByRole("heading", { level: 1, name: /free photography contests/i })).toBeVisible();

    const badges = page.locator("article span", { hasText: /^Free$/ });
    await expect(badges.first()).toBeVisible();
  });

  test("robots.txt points at the sitemap and hides private routes", async ({ request }) => {
    const response = await request.get("/robots.txt");

    expect(response.ok()).toBeTruthy();
    const body = await response.text();

    expect(body).toContain("Sitemap:");
    expect(body).toContain("Disallow: /u/");
    expect(body).toContain("Disallow: /api/");
  });

  test("sitemap lists contest URLs from the cursor feed", async ({ request }) => {
    const response = await request.get("/sitemap.xml");

    expect(response.ok()).toBeTruthy();
    const body = await response.text();

    expect(body).toContain("<urlset");
    // Static routes alone would mean the paged feed silently returned nothing.
    expect(body).toMatch(/<loc>[^<]*\/contests\/[a-z0-9-]+<\/loc>/);
  });

  test("pricing lists the seeded plans", async ({ page }) => {
    await page.goto("/pricing");

    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(page.getByRole("heading", { level: 2 }).first()).toBeVisible();
  });
});
