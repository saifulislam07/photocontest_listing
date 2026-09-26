import { apiDataOrNull } from "./api-client";
import { env } from "./env";
import type { AppConfig } from "./types";

/**
 * Website copy editors change under Admin → Settings → Website text. The API
 * sends every field with its default merged in; the defaults here only cover
 * the API being unreachable, and mirror App\Support\SiteContent.
 */
export type SiteContent = {
  site_name: string;
  brand_tagline: string;
  /** Null: show the current awards season. */
  masthead_note: string | null;
  copyright_name: string;
  trust_title: string;
  trust_body: string;
  trust_link_label: string;
  trust_link_url: string;
  free_eyebrow: string;
  free_title: string;
  free_body: string;
  free_button: string;
  journal_eyebrow: string;
  journal_title: string;
  journal_body: string;
  journal_link: string;
  newsletter_title: string;
  newsletter_note: string;
  tip_label: string;
  tip_text: string;
  /** Null: "The {site name} editors". */
  tip_author: string | null;
  payment_instructions: string;
};

const DEFAULTS: SiteContent = {
  site_name: env.siteName,
  brand_tagline: "PHOTO PRIZES",
  masthead_note: null,
  copyright_name: `${env.siteName} Photo Prizes`,
  trust_title: "Every listing checked by an editor.",
  trust_body:
    "Fees, deadlines and rules verified against the organiser's own page · Rights clauses flagged · We never take a cut of your entry.",
  trust_link_label: "How we list contests",
  trust_link_url: "/pages/about-us",
  free_eyebrow: "FREE TO ENTER",
  free_title: "No fee, no catch. Enter in minutes.",
  free_body: "Open calls that cost nothing to enter — a good warm-up before the big juried prizes.",
  free_button: "See all free contests",
  journal_eyebrow: "FROM THE JOURNAL",
  journal_title: "Advice, results and stories.",
  journal_body: "How to pick a contest, read the rules and edit a winning set.",
  journal_link: "Read the journal",
  newsletter_title: "Never miss a deadline again.",
  newsletter_note: "New contests worth entering, once a week. No spam.",
  tip_label: "BEFORE YOU ENTER",
  tip_text:
    "Read the rules and the rights clause before you pay a fee. A good contest never takes ownership of your images.",
  tip_author: null,
  payment_instructions:
    "Send the plan price by bKash, Nagad or bank transfer, then enter the method and transaction ID below. Your plan starts as soon as an admin verifies the payment.",
};

/**
 * Revalidated every five minutes, like the homepage, so an edit shows up
 * without a deploy. Several components call this per render; Next dedupes the
 * fetch.
 */
export async function getSiteContent(): Promise<SiteContent> {
  const config = await apiDataOrNull<AppConfig>("/app-config", {
    revalidate: 300,
    tags: ["config"],
  });

  const fromApi = Object.fromEntries(
    Object.entries(config?.content ?? {}).filter(([, value]) => value !== null && value !== ""),
  );

  return { ...DEFAULTS, ...fromApi };
}
