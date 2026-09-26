"use client";

import Link from "next/link";
import { useState } from "react";

import { env } from "@/lib/env";
import type { Category, Country } from "@/lib/types";

import {
  FormAlert,
  FormSection,
  ImageField,
  SelectField,
  SubmitButton,
  TextArea,
  TextField,
  buttonClass,
  type FieldErrors,
} from "./ui";

/**
 * Public contest submission (plan 5.4), in four numbered sections so a long
 * form reads as steps rather than a wall of boxes.
 *
 * Posts multipart straight to Laravel — there is no token involved, so nothing
 * needs hiding behind a relay, and a logo upload should not be proxied through
 * this app for no reason. Laravel's 422 `errors` map onto the fields as-is;
 * the 409 DUPLICATE_SUBMISSION code gets its own message. Length limits and
 * counters mirror ContestSubmissionRequest.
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
        window.scrollTo({ top: 0, behavior: "smooth" });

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
      } else {
        setFormError("Some details need another look. They are marked below.");
      }
    } catch {
      setFormError("Network error. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div className="rounded-md border border-border bg-input p-8 text-center sm:p-12">
        <div className="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
          <svg aria-hidden width="26" height="26" viewBox="0 0 24 24">
            <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="m5 12l5 5L20 7" />
          </svg>
        </div>
        <h2 className="mt-5 font-headings text-2xl font-bold">Thanks — your contest is queued for review</h2>
        <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-muted-foreground">
          An editor will check the details and publish it, usually within a few working days. We&apos;ll
          get in touch at the contact email if anything needs clarifying.
        </p>
        <Link href="/contests" className={`${buttonClass("outline")} mt-7`}>
          Browse open contests
        </Link>
      </div>
    );
  }

  return (
    <form method="post" onSubmit={submit} className="space-y-6" noValidate>
      {formError ? <FormAlert tone="error">{formError}</FormAlert> : null}

      <FormSection number="01" title="The contest" description="Who runs it and where entrants find it.">
        <TextField label="Contest title" name="title" errors={errors.title} maxLength={255} required />
        <div className="grid gap-5 sm:grid-cols-2">
          <TextField label="Organiser" name="organizer" errors={errors.organizer} maxLength={255} required />
          <TextField
            label="Contest website"
            name="website"
            type="url"
            placeholder="https://…"
            errors={errors.website}
            required
          />
        </div>
        <TextField
          label="Contact email"
          name="email"
          type="email"
          placeholder="you@organiser.com"
          errors={errors.email}
          required
          hint="Not published — used only if an editor needs to reach you."
        />
        <div className="grid gap-5 sm:grid-cols-2">
          <SelectField label="Category" name="category_id" errors={errors.category_id}>
            <option value="">Not sure</option>
            {categories.map((category) => (
              <option key={category.id} value={category.id}>
                {category.name}
              </option>
            ))}
          </SelectField>
          <SelectField label="Country" name="country_id" errors={errors.country_id}>
            <option value="">International</option>
            {countries.map((country) => (
              <option key={country.id} value={country.id}>
                {country.name}
              </option>
            ))}
          </SelectField>
        </div>
      </FormSection>

      <FormSection number="02" title="Deadline, fee and prize">
        <div className="grid gap-5 sm:grid-cols-2">
          <TextField label="Deadline" name="deadline" type="date" errors={errors.deadline} required />
          <SelectField
            label="Entry fee"
            name="fee_type"
            errors={errors.fee_type}
            value={feeType}
            onChange={(event) => setFeeType(event.target.value as "free" | "paid")}
          >
            <option value="free">Free to enter</option>
            <option value="paid">Paid entry</option>
          </SelectField>
        </div>

        {feeType === "paid" ? (
          <div className="grid grid-cols-[1fr_110px] gap-3 sm:w-1/2 sm:pr-2.5">
            <TextField
              label="Amount"
              name="entry_fee"
              type="number"
              min={0}
              step="0.01"
              inputMode="decimal"
              errors={errors.entry_fee}
              required
            />
            <TextField
              label="Currency"
              name="currency"
              placeholder="USD"
              maxLength={3}
              autoCapitalize="characters"
              errors={errors.currency}
            />
          </div>
        ) : null}

        <TextField
          label="Prize"
          name="prize"
          placeholder="e.g. $5,000 and a solo exhibition"
          errors={errors.prize}
          maxLength={255}
          required
        />
      </FormSection>

      <FormSection number="03" title="Description" description="What photographers read before they enter.">
        <TextField
          label="Teaser"
          name="teaser"
          errors={errors.teaser}
          maxLength={70}
          showCount
          optional
          hint="Used as the page title in search results."
        />
        <TextArea
          label="Short description"
          name="short_description"
          rows={2}
          errors={errors.short_description}
          maxLength={240}
          showCount
          required
          hint="The summary shown in search results and on listing cards."
        />
        <TextArea
          label="Full description"
          name="description"
          rows={7}
          errors={errors.description}
          maxLength={8000}
          required
        />
      </FormSection>

      <FormSection number="04" title="Rules and extras">
        <TextArea
          label="Eligibility"
          name="eligibility"
          rows={3}
          errors={errors.eligibility}
          maxLength={3000}
          required
          hint="Who can enter: ages, countries, amateurs or professionals."
        />
        <TextArea
          label="Copyright and usage rights"
          name="copyrights"
          rows={3}
          errors={errors.copyrights}
          maxLength={3000}
          required
          hint="What rights entrants keep, and what you may do with submitted work."
        />
        <TextField
          label="Backlink URL"
          name="backlink_url"
          type="url"
          placeholder="https://…"
          errors={errors.backlink_url}
          optional
          hint="A page on your site that links back to this listing."
        />
        <ImageField
          label="Logo or banner"
          name="logo"
          errors={errors.logo}
          optional
          hint="Up to 4 MB. A wide landscape image looks best on the listing."
        />
      </FormSection>

      <div className="flex flex-col-reverse items-center gap-4 sm:flex-row sm:justify-between">
        <p className="text-center text-xs text-muted-foreground sm:text-left">
          Free to list. An editor reviews every submission before it goes live.
        </p>
        <SubmitButton busy={busy} busyLabel="Submitting…">
          Submit for review
        </SubmitButton>
      </div>
    </form>
  );
}
