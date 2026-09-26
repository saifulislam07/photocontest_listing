/**
 * Domain shapes used across the app.
 *
 * These mirror the Laravel API resources. `src/types/api.d.ts` is generated
 * from the OpenAPI spec and is the source of truth for request/response
 * signatures; these named aliases exist so components read cleanly and so a
 * shape change shows up as a compile error in one place.
 */

export type Category = {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  contests_count?: number;
};

export type Country = {
  id: number;
  name: string;
  slug: string;
  iso_code?: string | null;
  contests_count?: number;
};

export type Tag = {
  id: number;
  name: string;
  slug: string;
};

export type Contest = {
  id: number;
  title: string;
  slug: string;
  organizer: string | null;
  category: Category | null;
  country: Country | null;
  entry_fee: number;
  is_free: boolean;
  currency: string;
  prize: string | null;
  deadline: string | null;
  description: string | null;
  rules?: string | null;
  eligibility?: string | null;
  /** Themes; sent on the detail endpoint only. */
  tags?: Tag[];
  banner_url: string | null;
  official_url_visible: boolean;
  submission_url_visible: boolean;
  status: string;
  is_featured?: boolean;
  is_slider?: boolean;
  published_at: string | null;
  created_at: string | null;
};

export type BlogPost = {
  id: number;
  title: string;
  slug: string;
  excerpt: string | null;
  content?: string | null;
  featured_image_url?: string | null;
  published_at: string | null;
};

export type Page = {
  id: number;
  title: string;
  slug: string;
  content?: string | null;
  seo_title?: string | null;
  seo_description?: string | null;
};

export type SubscriptionPackage = {
  id: number;
  name: string;
  slug: string;
  price: number;
  currency: string;
  duration_days: number;
  daily_link_view_limit: number | null;
  has_unlimited_access: boolean;
  is_featured: boolean;
};

export type MenuItem = {
  id: number;
  label: string;
  url: string;
  opens_new_tab: boolean;
  sort_order: number;
  children?: MenuItem[];
};

export type Menu = {
  id: number;
  name: string;
  location: string;
  items: MenuItem[];
};

export type Advertisement = {
  id: number;
  name: string;
  placement: string;
  image_url: string | null;
  target_url: string | null;
};

export type HomePayload = {
  featured_contests: Contest[];
  /** Editor-picked hero slides; absent from payloads cached before it existed. */
  slider_contests?: Contest[];
  deadline_soon: Contest[];
  categories: Category[];
  latest_posts: BlogPost[];
};

export type FacetOption = {
  id: number;
  name: string;
  slug: string;
  count: number;
};

export type ContestFilters = {
  categories: FacetOption[];
  countries: FacetOption[];
  fee: { free: number; paid: number; max: number };
  deadline: { within_7_days: number; within_30_days: number };
};

export type LinkAccess = {
  daily_limit: number | null;
  used_today: number;
  remaining: number | null;
  unlimited: boolean;
  guest_links_enabled: boolean;
};

export type UnlockedLink = {
  contest_id: number;
  submission_url: string | null;
  official_url: string | null;
  access: LinkAccess;
};

export type UserSubscription = {
  id: number;
  status: "active" | "expired" | "cancelled" | "pending_payment";
  starts_at: string | null;
  ends_at: string | null;
  package: SubscriptionPackage | null;
  /** The member's last payment claim for this plan, if any. */
  payment?: SubscriptionPayment | null;
};

export type SubscriptionPayment = {
  id: number;
  status: "pending" | "approved" | "rejected" | "refunded";
  method: string;
  transaction_id: string | null;
  amount: number;
  currency: string;
  submitted_at: string | null;
};

export type User = {
  id: number;
  name: string;
  email: string;
  email_verified_at?: string | null;
  roles?: string[];
};

export type AuthSession = {
  token_type: string;
  access_token: string;
  expires_at: string | null;
  user: User;
};

export type AppConfig = {
  app: {
    name: string;
    maintenance_mode: boolean;
    support_email: string | null;
  };
  access: {
    daily_free_link_view_limit: number;
    guest_can_view_links: boolean;
  };
  links: Record<string, string>;
  /** Editable website copy; see lib/site-content.ts. */
  content?: Partial<Record<string, string | null>>;
};

export type SitemapEntry = {
  id: number;
  slug: string;
  updated_at: string | null;
};
