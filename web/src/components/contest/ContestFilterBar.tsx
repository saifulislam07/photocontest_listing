"use client";

import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useTransition } from "react";

import type { ContestFilters } from "@/lib/types";

/**
 * Filter state lives in the URL, not in component state (plan 5.1).
 *
 * That makes every filtered view shareable, bookmarkable and indexable, and it
 * lets the server render the first page — a useState-based filter would force
 * the whole listing to be client-only.
 */
export function ContestFilterBar({ filters }: { filters: ContestFilters | null }) {
  const router = useRouter();
  const pathname = usePathname();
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

  const activeCount = ["q", "category_id", "country_id", "fee"].filter((key) =>
    searchParams.get(key),
  ).length;

  return (
    <div
      className="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
      data-pending={pending ? "" : undefined}
    >
      <div className="min-w-52 flex-1">
        <label htmlFor="filter-q" className="sr-only">
          Search contests
        </label>
        <input
          id="filter-q"
          type="search"
          defaultValue={searchParams.get("q") ?? ""}
          placeholder="Search contests…"
          onChange={(event) => {
            // Debounced by the browser's own change cadence would be nicer;
            // for now commit on Enter or blur to avoid a request per keypress.
            if (event.target.value === "") update("q", "");
          }}
          onKeyDown={(event) => {
            if (event.key === "Enter") update("q", event.currentTarget.value.trim());
          }}
          onBlur={(event) => update("q", event.currentTarget.value.trim())}
          className="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200 dark:border-slate-700 dark:bg-slate-950 dark:focus:ring-sky-900"
        />
      </div>

      <Select
        label="Category"
        value={searchParams.get("category_id") ?? ""}
        onChange={(value) => update("category_id", value)}
        options={(filters?.categories ?? []).map((option) => ({
          value: String(option.id),
          label: `${option.name} (${option.count})`,
        }))}
      />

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
        label="Entry fee"
        value={searchParams.get("fee") ?? ""}
        onChange={(value) => update("fee", value)}
        options={[
          { value: "free", label: `Free${filters ? ` (${filters.fee.free})` : ""}` },
          { value: "paid", label: `Paid${filters ? ` (${filters.fee.paid})` : ""}` },
        ]}
      />

      {activeCount > 0 ? (
        <button
          type="button"
          onClick={() => startTransition(() => router.push(pathname, { scroll: false }))}
          className="rounded-md px-3 py-2 text-sm font-medium text-slate-600 underline-offset-4 hover:underline dark:text-slate-300"
        >
          Clear {activeCount} filter{activeCount === 1 ? "" : "s"}
        </button>
      ) : null}
    </div>
  );
}

function Select({
  label,
  value,
  onChange,
  options,
}: {
  label: string;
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
        className="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-sky-500 dark:border-slate-700 dark:bg-slate-950"
      >
        <option value="">{label}: any</option>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}
