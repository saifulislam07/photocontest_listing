"use client";

import { useState } from "react";

import { env } from "@/lib/env";
import type { Category, Country } from "@/lib/types";

type FieldErrors = Record<string, string[]>;

/**
 * Public contest submission (plan 5.4).
 *
 * Posts multipart straight to Laravel — there is no token involved, so nothing
 * needs hiding behind a relay, and a logo upload should not be proxied through
 * this app for no reason. Laravel's 422 `errors` map onto the fields as-is;
 * the 409 DUPLICATE_SUBMISSION code gets its own message.
 */
export function SubmitContestForm({
  categories,
  countries,
}: {
  categories: Category[];
  countries: Country[];
}) {
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  const [feeType, setFeeType] = useState<"free" | "paid">("free");

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setErrors({});
    setFormError(null);

    try {
      const response = await fetch(`${env.apiUrl}/api/v1/contests/submit`, {
        method: "POST",
        headers: { Accept: "application/json" },
        body: new FormData(event.currentTarget),
      });

      if (response.ok) {
        setDone(true);

        return;
      }

      const payload = await response.json().catch(() => null);

      if (payload?.code === "DUPLICATE_SUBMISSION") {
        setFormError("That contest is already listed or awaiting review.");

        return;
      }

      if (payload?.code === "RATE_LIMITED") {
        setFormError("Too many submissions from here. Please try again later.");

        return;
      }

      setErrors(payload?.errors ?? {});
      if (!payload?.errors || Object.keys(payload.errors).length === 0) {
        setFormError(payload?.message ?? "Could not submit the contest.");
      }
    } catch {
      setFormError("Network error. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div className="mt-8 rounded-xl border border-emerald-200 bg-emerald-50 p-6 dark:border-emerald-900 dark:bg-emerald-950">
        <h2 className="text-lg font-semibold text-emerald-900 dark:text-emerald-100">
          Thanks — your contest is queued for review
        </h2>
        <p className="mt-2 text-sm text-emerald-800 dark:text-emerald-200">
          An editor will check the details and publish it, usually within a few
          working days.
        </p>
      </div>
    );
  }

  return (
    <form method="post" onSubmit={submit} className="mt-8 space-y-5" noValidate>
      {formError ? (
        <p
          role="alert"
          className="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-200"
        >
          {formError}
        </p>
      ) : null}

      <Field label="Contest title" name="title" errors={errors.title} required />
      <Field label="Organiser" name="organizer" errors={errors.organizer} required />
      <Field
        label="Contact email"
        name="email"
        type="email"
        errors={errors.email}
        required
        hint="Not published — used only if an editor needs to reach you."
      />
      <Field
        label="Contest website"
        name="website"
        type="url"
        placeholder="https://…"
        errors={errors.website}
        required
      />
      <Field
        label="Deadline"
        name="deadline"
        type="date"
        errors={errors.deadline}
        required
      />

      <div className="grid gap-5 sm:grid-cols-2">
        <Select label="Category" name="category_id" errors={errors.category_id}>
          <option value="">Not sure</option>
          {categories.map((category) => (
            <option key={category.id} value={category.id}>
              {category.name}
            </option>
          ))}
        </Select>

        <Select label="Country" name="country_id" errors={errors.country_id}>
          <option value="">International</option>
          {countries.map((country) => (
            <option key={country.id} value={country.id}>
              {country.name}
            </option>
          ))}
        </Select>
      </div>

      <div className="grid gap-5 sm:grid-cols-2">
        <Select
          label="Entry fee"
          name="fee_type"
          errors={errors.fee_type}
          value={feeType}
          onChange={(value) => setFeeType(value as "free" | "paid")}
        >
          <option value="free">Free to enter</option>
          <option value="paid">Paid entry</option>
        </Select>

        {feeType === "paid" ? (
          <div className="grid grid-cols-[1fr_100px] gap-2">
            <Field label="Amount" name="entry_fee" type="number" errors={errors.entry_fee} />
            <Field label="Currency" name="currency" placeholder="USD" errors={errors.currency} />
          </div>
        ) : null}
      </div>

      <Field label="Prize" name="prize" errors={errors.prize} required />
      <Field
        label="Teaser"
        name="teaser"
        errors={errors.teaser}
        hint="Up to 70 characters — used as the page title in search results."
      />
      <Textarea
        label="Short description"
        name="short_description"
        rows={2}
        errors={errors.short_description}
        required
        hint="Up to 240 characters — the search-result summary."
      />
      <Textarea
        label="Full description"
        name="description"
        rows={6}
        errors={errors.description}
        required
      />
      <Textarea label="Eligibility" name="eligibility" rows={3} errors={errors.eligibility} required />
      <Textarea
        label="Copyright and usage rights"
        name="copyrights"
        rows={3}
        errors={errors.copyrights}
        required
        hint="What rights entrants keep, and what you may do with submitted work."
      />
      <Field
        label="Backlink URL"
        name="backlink_url"
        type="url"
        errors={errors.backlink_url}
        hint="Optional — a page on your site that links back to this listing."
      />

      <div>
        <label
          htmlFor="logo"
          className="block text-sm font-medium text-slate-700 dark:text-slate-300"
        >
          Logo or banner
        </label>
        <input
          id="logo"
          name="logo"
          type="file"
          accept="image/*"
          className="mt-1 w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-slate-400 dark:file:bg-slate-800 dark:file:text-slate-200"
        />
        {errors.logo?.[0] ? (
          <p className="mt-1 text-sm text-rose-600 dark:text-rose-400">{errors.logo[0]}</p>
        ) : null}
      </div>

      <button
        type="submit"
        disabled={busy}
        className="w-full rounded-md bg-slate-900 px-4 py-3 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
      >
        {busy ? "Submitting…" : "Submit for review"}
      </button>
    </form>
  );
}

function fieldClasses(hasError: boolean) {
  return `mt-1 w-full rounded-md border px-3 py-2 text-sm outline-none focus:ring-2 dark:bg-slate-950 ${
    hasError
      ? "border-rose-400 focus:border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900"
      : "border-slate-300 focus:border-sky-500 focus:ring-sky-200 dark:border-slate-700 dark:focus:ring-sky-900"
  }`;
}

function Label({ htmlFor, children }: { htmlFor: string; children: React.ReactNode }) {
  return (
    <label htmlFor={htmlFor} className="block text-sm font-medium text-slate-700 dark:text-slate-300">
      {children}
    </label>
  );
}

function Messages({ id, hint, errors }: { id: string; hint?: string; errors?: string[] }) {
  if (errors?.length) {
    return (
      <p id={`${id}-error`} className="mt-1 text-sm text-rose-600 dark:text-rose-400">
        {errors[0]}
      </p>
    );
  }

  if (hint) {
    return <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{hint}</p>;
  }

  return null;
}

function Field({
  label,
  name,
  type = "text",
  placeholder,
  errors,
  required,
  hint,
}: {
  label: string;
  name: string;
  type?: string;
  placeholder?: string;
  errors?: string[];
  required?: boolean;
  hint?: string;
}) {
  const id = `f-${name}`;
  const hasError = Boolean(errors?.length);

  return (
    <div>
      <Label htmlFor={id}>{label}</Label>
      <input
        id={id}
        name={name}
        type={type}
        placeholder={placeholder}
        required={required}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        className={fieldClasses(hasError)}
      />
      <Messages id={id} hint={hint} errors={errors} />
    </div>
  );
}

function Textarea({
  label,
  name,
  rows,
  errors,
  required,
  hint,
}: {
  label: string;
  name: string;
  rows: number;
  errors?: string[];
  required?: boolean;
  hint?: string;
}) {
  const id = `f-${name}`;
  const hasError = Boolean(errors?.length);

  return (
    <div>
      <Label htmlFor={id}>{label}</Label>
      <textarea
        id={id}
        name={name}
        rows={rows}
        required={required}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        className={fieldClasses(hasError)}
      />
      <Messages id={id} hint={hint} errors={errors} />
    </div>
  );
}

function Select({
  label,
  name,
  errors,
  children,
  value,
  onChange,
}: {
  label: string;
  name: string;
  errors?: string[];
  children: React.ReactNode;
  value?: string;
  onChange?: (value: string) => void;
}) {
  const id = `f-${name}`;
  const hasError = Boolean(errors?.length);

  return (
    <div>
      <Label htmlFor={id}>{label}</Label>
      <select
        id={id}
        name={name}
        aria-invalid={hasError}
        className={fieldClasses(hasError)}
        {...(onChange ? { value, onChange: (e) => onChange(e.target.value) } : {})}
      >
        {children}
      </select>
      <Messages id={id} errors={errors} />
    </div>
  );
}
