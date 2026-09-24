"use client";

import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useTransition } from "react";

import type { ContestFilters } from "@/lib/types";
import { cn } from "@/lib/utils";

/** How many category pills to show before the rest live in the dropdown. */
const PILL_COUNT = 7;

/**
 * Filter state lives in the URL, not in component state (plan 5.1).
 *
 * That makes every filtered view shareable, bookmarkable and indexable, and it
 * lets the server render the first page — a useState-based filter would force
 * the whole listing to be client-only.
 */
export function ContestFilterBar({
  filters,
  basePath,
}: {
  filters: ContestFilters | null;
  /** Where filtering navigates to; the home page sends visitors to /contests. */
  basePath?: string;
}) {
  const router = useRouter();
  const currentPath = usePathname();
  const pathname = basePath ?? currentPath;
  const searchParams = useSearchParams();
  const [pending, startTransition] = useTransition();

  function update(key: string, value: string) {
    const params = new URLSearchParams(searchParams.toString());

    if (value) {
      params.set(key, value);
    } else {
      params.delete(key);
    }

    // Changing a filter always returns to the first page; staying on page 7 of
    // the old result set is never what the user meant.
    params.delete("page");
    params.delete("cursor");

    startTransition(() => {
      router.push(`${pathname}?${params.toString()}`, { scroll: false });
    });
  }

  const activeCount = ["q", "category_id", "country_id", "fee", "deadline"].filter((key) =>
    searchParams.get(key),
  ).length;

  const categoryId = searchParams.get("category_id") ?? "";
  const categories = (filters?.categories ?? []).slice().sort((a, b) => b.count - a.count);
  const pills = categories.slice(0, PILL_COUNT);
  // A category picked from the dropdown still gets a pill, so the active state
  // is always visible.
  const picked = categories.find((option) => String(option.id) === categoryId);
  if (picked && !pills.includes(picked)) pills.push(picked);

  const total = filters ? filters.fee.free + filters.fee.paid : null;

  return (
    <div className="border-y border-border bg-paper" data-pending={pending ? "" : undefined}>
      <div className="mx-auto flex max-w-360 flex-col gap-4 px-4 py-5 sm:px-6 lg:px-10 xl:flex-row xl:items-center xl:gap-3">
        <p className="mr-2 font-headings text-xl whitespace-nowrap italic">Browse the board —</p>

        <div role="group" aria-label="Category" className="flex min-w-0 flex-wrap gap-2 xl:flex-1">
          <Pill active={!categoryId} onClick={() => update("category_id", "")}>
            All{total !== null ? ` (${total.toLocaleString()})` : ""}
          </Pill>
          {pills.map((option) => (
            <Pill
              key={option.id}
              active={String(option.id) === categoryId}
              onClick={() => update("category_id", String(option.id))}
            >
              {option.name}
            </Pill>
          ))}
        </div>

        <div className="flex flex-wrap gap-2 xl:flex-nowrap">
          <div className="min-w-44 flex-1 xl:w-48 xl:flex-none">
            <label htmlFor="filter-q" className="sr-only">
              Search contests
            </label>
            <input
              id="filter-q"
              type="search"
              defaultValue={searchParams.get("q") ?? ""}
              placeholder="Search contests…"
              onChange={(event) => {
                // Commit on Enter or blur to avoid a request per keypress.
                if (event.target.value === "") update("q", "");
              }}
              onKeyDown={(event) => {
                if (event.key === "Enter") update("q", event.currentTarget.value.trim());
              }}
              onBlur={(event) => update("q", event.currentTarget.value.trim())}
              className={controlClass}
            />
          </div>

          <Select
            label="Country"
            value={searchParams.get("country_id") ?? ""}
            onChange={(value) => update("country_id", value)}
            options={(filters?.countries ?? []).map((option) => ({
              value: String(option.id),
              label: `${option.name} (${option.count})`,
            }))}
          />

          <Select
            label="Fee"
            anyLabel="All"
            value={searchParams.get("fee") ?? ""}
            onChange={(value) => update("fee", value)}
            options={[
              { value: "free", label: `Free${filters ? ` (${filters.fee.free})` : ""}` },
              { value: "paid", label: `Paid${filters ? ` (${filters.fee.paid})` : ""}` },
            ]}
          />

          {pathname === "/contests" ? (
            <Select
              label="Deadline"
              value={searchParams.get("deadline") ?? ""}
              onChange={(value) => update("deadline", value)}
              options={[{ value: "soon", label: "Next 14 days" }]}
            />
          ) : null}

          {activeCount > 0 ? (
            <button
              type="button"
              onClick={() => startTransition(() => router.push(pathname, { scroll: false }))}
              className="px-2 py-2 text-sm font-medium whitespace-nowrap text-accent underline-offset-4 hover:underline"
            >
              Clear {activeCount} filter{activeCount === 1 ? "" : "s"}
            </button>
          ) : null}
        </div>
      </div>
    </div>
  );
}

const controlClass =
  "w-full rounded-sm border border-border bg-background px-4 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-foreground focus:outline-none";

function Pill({
  active,
  onClick,
  children,
}: {
  active: boolean;
  onClick: () => void;
  children: React.ReactNode;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-pressed={active}
      className={cn(
        "rounded-full border px-4 py-2 text-sm transition",
        active
          ? "border-foreground bg-foreground font-medium text-background"
          : "border-border bg-background text-foreground hover:border-foreground",
      )}
    >
      {children}
    </button>
  );
}

function Select({
  label,
  anyLabel = "Any",
  value,
  onChange,
  options,
}: {
  label: string;
  anyLabel?: string;
  value: string;
  onChange: (value: string) => void;
  options: { value: string; label: string }[];
}) {
  const id = `filter-${label.toLowerCase().replace(/\s+/g, "-")}`;

  return (
    <div>
      <label htmlFor={id} className="sr-only">
        {label}
      </label>
      <select
        id={id}
        value={value}
        onChange={(event) => onChange(event.target.value)}
        className={cn(controlClass, "w-auto max-w-44 cursor-pointer")}
      >
        <option value="">
          {label}: {anyLabel}
        </option>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {label}: {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}
