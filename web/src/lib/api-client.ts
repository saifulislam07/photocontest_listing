import { env } from "./env";

/**
 * The one place this app talks to Laravel.
 *
 * Every response uses the envelope { status, message, data, meta } and every
 * error carries a stable `code` from App\Support\ErrorCode. Callers get the
 * unwrapped `data` and, on failure, an ApiError they can branch on by code —
 * never by message text, which is localised and gets reworded.
 */

export type ApiMeta = {
  current_page?: number;
  last_page?: number;
  per_page?: number;
  total?: number;
  next_cursor?: string | null;
  prev_cursor?: string | null;
  has_more?: boolean;
};

export type ApiEnvelope<T> = {
  status: boolean;
  message: string;
  data: T;
  meta?: ApiMeta;
};

export type ApiErrorBody = {
  status: false;
  message: string;
  code: string;
  errors?: Record<string, string[]>;
  data: null;
};

/** Mirrors App\Support\ErrorCode. Kept as a union so a typo fails to compile. */
export type ErrorCode =
  | "ERROR"
  | "SERVER_ERROR"
  | "VALIDATION_ERROR"
  | "NOT_FOUND"
  | "RATE_LIMITED"
  | "UNAUTHENTICATED"
  | "FORBIDDEN"
  | "INVALID_CREDENTIALS"
  | "TOKEN_EXPIRED"
  | "EMAIL_NOT_VERIFIED"
  | "SUBSCRIPTION_REQUIRED"
  | "DAILY_LIMIT_REACHED"
  | "GUEST_ACCESS_DISABLED"
  | "PAYMENT_FAILED"
  | "DUPLICATE_TRANSACTION"
  | "CONTEST_UNAVAILABLE"
  | "DUPLICATE_SUBMISSION"
  | "ALREADY_EXISTS";

export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly code: ErrorCode | string,
    message: string,
    readonly errors: Record<string, string[]> = {},
    readonly data: unknown = null,
  ) {
    super(message);
    this.name = "ApiError";
  }

  get isUnauthenticated(): boolean {
    return this.code === "UNAUTHENTICATED" || this.code === "TOKEN_EXPIRED";
  }

  /** 402 — the caller should show the paywall, not an error toast. */
  get isPaywalled(): boolean {
    return (
      this.code === "SUBSCRIPTION_REQUIRED" ||
      this.code === "DAILY_LIMIT_REACHED" ||
      this.code === "GUEST_ACCESS_DISABLED"
    );
  }

  get isValidation(): boolean {
    return this.code === "VALIDATION_ERROR";
  }
}

export type RequestOptions = {
  method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
  body?: unknown;
  query?: Record<string, string | number | boolean | null | undefined>;
  token?: string | null;
  /**
   * Next.js caching. Omit for the default (no store) — anything user-specific
   * must never be cached, so opting in is deliberate.
   */
  revalidate?: number | false;
  tags?: string[];
  signal?: AbortSignal;
};

function buildUrl(path: string, query?: RequestOptions["query"]): string {
  const url = new URL(
    `/api/v1${path.startsWith("/") ? path : `/${path}`}`,
    env.apiUrl,
  );

  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined && value !== null && value !== "") {
      url.searchParams.set(key, String(value));
    }
  }

  return url.toString();
}

export async function apiFetch<T>(
  path: string,
  options: RequestOptions = {},
): Promise<{ data: T; meta: ApiMeta }> {
  const { method = "GET", body, query, token, revalidate, tags, signal } = options;

  const isFormData = typeof FormData !== "undefined" && body instanceof FormData;

  const headers: Record<string, string> = { Accept: "application/json" };
  if (body !== undefined && !isFormData) headers["Content-Type"] = "application/json";
  if (token) headers.Authorization = `Bearer ${token}`;

  const response = await fetch(buildUrl(path, query), {
    method,
    headers,
    signal,
    body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
    // Static rendering needs an explicit revalidate; everything else is live.
    ...(revalidate === undefined || revalidate === false
      ? { cache: "no-store" as const }
      : { next: { revalidate, tags } }),
  });

  const payload = await response.json().catch(() => null);

  if (!response.ok || !payload || payload.status === false) {
    const error = (payload ?? {}) as Partial<ApiErrorBody>;

    throw new ApiError(
      response.status,
      error.code ?? "ERROR",
      error.message ?? `Request failed with status ${response.status}`,
      error.errors ?? {},
      error.data ?? null,
    );
  }

  return {
    data: (payload as ApiEnvelope<T>).data,
    meta: (payload as ApiEnvelope<T>).meta ?? {},
  };
}

/** Convenience for the common case where only the payload matters. */
export async function apiData<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const { data } = await apiFetch<T>(path, options);

  return data;
}

/**
 * List endpoints that must not fail a build.
 *
 * Static generation happens at deploy time, so an endpoint that is briefly
 * unreachable would otherwise turn a transient blip into a failed deploy.
 * Returning an empty page instead lets the build finish, and ISR refills the
 * real content on the next revalidation.
 */
export async function apiListOrEmpty<T>(
  path: string,
  options: RequestOptions = {},
): Promise<{ data: T[]; meta: ApiMeta }> {
  try {
    return await apiFetch<T[]>(path, options);
  } catch {
    return { data: [], meta: {} };
  }
}

/**
 * For pages that should still render when an optional section fails —
 * a missing menu must not take down the whole site.
 */
export async function apiDataOrNull<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T | null> {
  try {
    return await apiData<T>(path, options);
  } catch {
    return null;
  }
}
