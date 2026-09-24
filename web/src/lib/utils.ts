import { clsx, type ClassValue } from "clsx";
import { twMerge } from "tailwind-merge";

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

export function formatDate(value: string | null | undefined): string {
  if (!value) return "—";

  return new Date(value).toLocaleDateString("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
}

export function formatMoney(amount: number, currency = "USD"): string {
  if (amount <= 0) return "Free";

  try {
    return new Intl.NumberFormat("en-GB", {
      style: "currency",
      currency,
      maximumFractionDigits: 2,
    }).format(amount);
  } catch {
    // An unknown currency code should not blow up a listing card.
    return `${currency} ${amount.toFixed(2)}`;
  }
}

/**
 * Days until a deadline. Negative means it has passed; null means there is
 * no deadline at all, which is different from "0 days left".
 */
export function daysUntil(date: string | null | undefined): number | null {
  if (!date) return null;

  const target = new Date(date);
  if (Number.isNaN(target.getTime())) return null;

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  target.setHours(0, 0, 0, 0);

  return Math.round((target.getTime() - today.getTime()) / 86_400_000);
}

export function deadlineLabel(date: string | null | undefined): string {
  const days = daysUntil(date);

  if (days === null) return "No deadline";
  if (days < 0) return "Closed";
  if (days === 0) return "Closes today";
  if (days === 1) return "1 day left";
  if (days <= 30) return `${days} days left`;

  return formatDate(date);
}

/** Strips HTML and clips to a length, for card summaries and meta tags. */
export function excerpt(html: string | null | undefined, length = 160): string {
  if (!html) return "";

  const text = html.replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();

  return text.length <= length ? text : `${text.slice(0, length - 1).trimEnd()}…`;
}

/** "$25" rather than "US$25.00" — for tight table cells. */
export function formatMoneyShort(amount: number, currency = "USD"): string {
  if (amount <= 0) return "Free";

  try {
    return new Intl.NumberFormat("en-US", {
      style: "currency",
      currency,
      currencyDisplay: "narrowSymbol",
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    }).format(amount);
  } catch {
    return `${currency} ${amount}`;
  }
}

/** "Nov 24 · 6 days" — the date and the countdown in one cell. */
export function deadlineShort(date: string | null | undefined): string {
  const days = daysUntil(date);

  if (days === null) return "Rolling";
  if (days < 0) return "Closed";

  const day = new Date(date!).toLocaleDateString("en-US", { month: "short", day: "2-digit" });

  if (days === 0) return `${day} · today`;

  return `${day} · ${days} day${days === 1 ? "" : "s"}`;
}
