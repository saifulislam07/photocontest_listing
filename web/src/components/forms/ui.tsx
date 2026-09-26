"use client";

import { useState } from "react";

import { cn } from "@/lib/utils";

/**
 * The building blocks every public form shares, in the Lumen tokens (ink on
 * warm paper, terracotta accent, PT Serif headings) so a form looks like the
 * rest of the site rather than a default admin template.
 *
 * Each field wires its label, hint and error to the control by id, so screen
 * readers announce the hint, and the error once there is one.
 */

export type FieldErrors = Record<string, string[]>;

type Common = {
  label: string;
  name: string;
  /** Laravel's 422 errors for this field; the first one is shown. */
  errors?: string[];
  hint?: React.ReactNode;
  /** Marks the label "Optional" instead of making every required one loud. */
  optional?: boolean;
  className?: string;
  /** Element ids are `${idPrefix}-${name}`; kept per form so ids stay stable (the e2e suite uses them). */
  idPrefix?: string;
};

export function controlClass(invalid: boolean) {
  return cn(
    "block w-full rounded-sm border bg-input px-3.5 py-2.5 text-[15px] text-foreground outline-none transition",
    "placeholder:text-muted-foreground/60 focus:ring-4 disabled:opacity-60",
    // The attribute, not :read-only: a <select> always matches :read-only and
    // would look disabled.
    "[&[readonly]]:cursor-default [&[readonly]]:bg-secondary/60 [&[readonly]]:text-muted-foreground",
    invalid
      ? "border-red-600/70 focus:border-red-600 focus:ring-red-600/15 dark:border-red-400/70 dark:focus:border-red-400"
      : "border-border hover:border-foreground/30 focus:border-foreground/70 focus:ring-foreground/10",
  );
}

function describedBy(id: string, errors?: string[], hint?: React.ReactNode) {
  if (errors?.length) return `${id}-error`;

  return hint ? `${id}-hint` : undefined;
}

export function FieldShell({
  id,
  label,
  errors,
  hint,
  optional,
  aside,
  className,
  children,
}: Omit<Common, "name"> & { id: string; aside?: React.ReactNode; children: React.ReactNode }) {
  return (
    <div className={className}>
      <div className="mb-1.5 flex items-baseline justify-between gap-3">
        <label htmlFor={id} className="text-sm font-medium text-foreground">
          {label}
          {optional ? <span className="ml-1.5 text-xs font-normal text-muted-foreground">Optional</span> : null}
        </label>
        {aside}
      </div>
      {children}
      {errors?.length ? (
        <p id={`${id}-error`} className="mt-1.5 flex items-start gap-1.5 text-sm text-red-700 dark:text-red-400">
          <svg aria-hidden width="16" height="16" viewBox="0 0 24 24" className="mt-0.5 shrink-0">
            <path fill="currentColor" d="M12 2a10 10 0 1 0 0 20a10 10 0 0 0 0-20m0 15a1.25 1.25 0 1 1 0-2.5a1.25 1.25 0 0 1 0 2.5m1-5a1 1 0 0 1-2 0V7a1 1 0 0 1 2 0z" />
          </svg>
          {errors[0]}
        </p>
      ) : hint ? (
        <p id={`${id}-hint`} className="mt-1.5 text-xs leading-relaxed text-muted-foreground">
          {hint}
        </p>
      ) : null}
    </div>
  );
}

/** "42 / 70", turning to the accent colour near the limit. */
function Counter({ length, max }: { length: number; max: number }) {
  return (
    <span
      aria-hidden
      className={cn("text-xs tabular-nums", length > max * 0.9 ? "text-accent" : "text-muted-foreground")}
    >
      {length} / {max}
    </span>
  );
}

export function TextField({
  label,
  name,
  idPrefix = "f",
  errors,
  hint,
  optional,
  className,
  type = "text",
  maxLength,
  showCount,
  defaultValue,
  ...input
}: Common &
  Omit<React.InputHTMLAttributes<HTMLInputElement>, "name" | "className"> & { showCount?: boolean }) {
  const id = `${idPrefix}-${name}`;
  const invalid = Boolean(errors?.length);
  const [revealed, setRevealed] = useState(false);
  const [length, setLength] = useState(String(defaultValue ?? "").length);
  const isPassword = type === "password";

  return (
    <FieldShell
      id={id}
      label={label}
      errors={errors}
      hint={hint}
      optional={optional}
      className={className}
      aside={showCount && maxLength ? <Counter length={length} max={maxLength} /> : null}
    >
      <div className="relative">
        <input
          id={id}
          name={name}
          type={isPassword && revealed ? "text" : type}
          maxLength={maxLength}
          defaultValue={defaultValue}
          aria-invalid={invalid}
          aria-describedby={describedBy(id, errors, hint)}
          onInput={showCount ? (event) => setLength(event.currentTarget.value.length) : undefined}
          className={cn(controlClass(invalid), isPassword && "pr-16")}
          {...input}
        />
        {isPassword ? (
          <button
            type="button"
            onClick={() => setRevealed((value) => !value)}
            aria-pressed={revealed}
            aria-controls={id}
            className="absolute inset-y-1 right-1 rounded-xs px-2.5 text-xs font-medium text-muted-foreground transition hover:bg-secondary hover:text-foreground"
          >
            {revealed ? "Hide" : "Show"}
          </button>
        ) : null}
      </div>
    </FieldShell>
  );
}

export function TextArea({
  label,
  name,
  idPrefix = "f",
  errors,
  hint,
  optional,
  className,
  maxLength,
  showCount,
  rows = 4,
  ...textarea
}: Common &
  Omit<React.TextareaHTMLAttributes<HTMLTextAreaElement>, "name" | "className"> & { showCount?: boolean }) {
  const id = `${idPrefix}-${name}`;
  const invalid = Boolean(errors?.length);
  const [length, setLength] = useState(0);

  return (
    <FieldShell
      id={id}
      label={label}
      errors={errors}
      hint={hint}
      optional={optional}
      className={className}
      aside={showCount && maxLength ? <Counter length={length} max={maxLength} /> : null}
    >
      <textarea
        id={id}
        name={name}
        rows={rows}
        maxLength={maxLength}
        aria-invalid={invalid}
        aria-describedby={describedBy(id, errors, hint)}
        onInput={showCount ? (event) => setLength(event.currentTarget.value.length) : undefined}
        className={cn(controlClass(invalid), "resize-y leading-relaxed")}
        {...textarea}
      />
    </FieldShell>
  );
}

export function SelectField({
  label,
  name,
  idPrefix = "f",
  errors,
  hint,
  optional,
  className,
  children,
  ...select
}: Common & Omit<React.SelectHTMLAttributes<HTMLSelectElement>, "name" | "className">) {
  const id = `${idPrefix}-${name}`;
  const invalid = Boolean(errors?.length);

  return (
    <FieldShell id={id} label={label} errors={errors} hint={hint} optional={optional} className={className}>
      <div className="relative">
        <select
          id={id}
          name={name}
          aria-invalid={invalid}
          aria-describedby={describedBy(id, errors, hint)}
          className={cn(controlClass(invalid), "appearance-none pr-10")}
          {...select}
        >
          {children}
        </select>
        <svg
          aria-hidden
          width="16"
          height="16"
          viewBox="0 0 24 24"
          className="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted-foreground"
        >
          <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="m6 9l6 6l6-6" />
        </svg>
      </div>
    </FieldShell>
  );
}

/**
 * An image picker as a drop area: click to browse or drop a file on it (the
 * real input covers the box, so native drag and drop works), with a preview
 * once something is chosen.
 */
export function ImageField({
  label,
  name,
  idPrefix = "f",
  errors,
  hint,
  optional,
  className,
}: Common) {
  const id = `${idPrefix}-${name}`;
  const invalid = Boolean(errors?.length);
  const [file, setFile] = useState<{ name: string; url: string } | null>(null);

  return (
    <FieldShell id={id} label={label} errors={errors} hint={hint} optional={optional} className={className}>
      <div
        className={cn(
          "relative flex items-center gap-4 rounded-sm border border-dashed bg-input p-4 transition focus-within:ring-4",
          invalid
            ? "border-red-600/70 focus-within:ring-red-600/15"
            : "border-foreground/25 hover:border-foreground/50 focus-within:border-foreground/70 focus-within:ring-foreground/10",
        )}
      >
        <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xs bg-secondary text-muted-foreground">
          {file ? (
            // A local blob preview; next/image cannot optimise it.
            // eslint-disable-next-line @next/next/no-img-element
            <img src={file.url} alt="" className="size-full object-cover" />
          ) : (
            <svg aria-hidden width="22" height="22" viewBox="0 0 24 24">
              <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.8" d="M4 16l4.6-4.6a2 2 0 0 1 2.8 0L16 16m-2-2l1.6-1.6a2 2 0 0 1 2.8 0L20 14M14 8h.01M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2" />
            </svg>
          )}
        </div>
        <div className="min-w-0 text-sm">
          <p className="truncate font-medium text-foreground">{file ? file.name : "Choose an image or drop it here"}</p>
          <p className="text-xs text-muted-foreground">{file ? "Click to choose a different one" : "JPG, PNG or WebP"}</p>
        </div>
        <input
          id={id}
          name={name}
          type="file"
          accept="image/jpeg,image/png,image/webp"
          aria-invalid={invalid}
          aria-describedby={describedBy(id, errors, hint)}
          onChange={(event) => {
            const chosen = event.currentTarget.files?.[0];
            if (file) URL.revokeObjectURL(file.url);
            setFile(chosen ? { name: chosen.name, url: URL.createObjectURL(chosen) } : null);
          }}
          className="absolute inset-0 cursor-pointer opacity-0"
        />
      </div>
    </FieldShell>
  );
}

function Spinner() {
  return (
    <svg aria-hidden width="16" height="16" viewBox="0 0 24 24" className="animate-spin">
      <path fill="none" stroke="currentColor" strokeLinecap="round" strokeWidth="2.5" d="M12 3a9 9 0 1 0 9 9" />
    </svg>
  );
}

const buttonVariants = {
  primary: "bg-foreground text-background hover:bg-foreground/85",
  accent: "bg-accent text-accent-foreground hover:brightness-110",
  danger: "bg-red-700 text-white hover:bg-red-800",
  outline: "border border-border bg-transparent text-foreground hover:border-foreground/40 hover:bg-secondary/60",
  "outline-danger":
    "border border-red-300 bg-transparent text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950",
} as const;

export function buttonClass(variant: keyof typeof buttonVariants = "primary", full = false) {
  return cn(
    "inline-flex items-center justify-center gap-2 rounded-sm px-5 py-3 text-sm font-medium transition",
    "focus-visible:ring-4 focus-visible:ring-foreground/15 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60",
    buttonVariants[variant],
    full && "w-full",
  );
}

export function SubmitButton({
  busy,
  busyLabel = "Please wait…",
  variant = "primary",
  full = false,
  children,
}: {
  busy: boolean;
  busyLabel?: string;
  variant?: keyof typeof buttonVariants;
  full?: boolean;
  children: React.ReactNode;
}) {
  return (
    <button type="submit" disabled={busy} aria-busy={busy} className={buttonClass(variant, full)}>
      {busy ? (
        <>
          <Spinner />
          {busyLabel}
        </>
      ) : (
        children
      )}
    </button>
  );
}

export function FormAlert({
  tone,
  title,
  children,
}: {
  tone: "error" | "success";
  title?: string;
  children?: React.ReactNode;
}) {
  return (
    <div
      role={tone === "error" ? "alert" : "status"}
      className={cn(
        "flex gap-3 rounded-sm border px-4 py-3 text-sm",
        tone === "error"
          ? "border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
          : "border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100",
      )}
    >
      <svg aria-hidden width="18" height="18" viewBox="0 0 24 24" className="mt-0.5 shrink-0">
        {tone === "error" ? (
          <path fill="currentColor" d="M12 2a10 10 0 1 0 0 20a10 10 0 0 0 0-20m0 15a1.25 1.25 0 1 1 0-2.5a1.25 1.25 0 0 1 0 2.5m1-5a1 1 0 0 1-2 0V7a1 1 0 0 1 2 0z" />
        ) : (
          <path fill="currentColor" d="M12 2a10 10 0 1 0 0 20a10 10 0 0 0 0-20m4.7 7.7l-5.5 5.5a1 1 0 0 1-1.4 0l-2.5-2.5a1 1 0 1 1 1.4-1.4l1.8 1.8l4.8-4.8a1 1 0 1 1 1.4 1.4" />
        )}
      </svg>
      <div className="space-y-1">
        {title ? <p className="font-medium">{title}</p> : null}
        {children}
      </div>
    </div>
  );
}

/** A numbered block of a long form: "01 — The contest". */
export function FormSection({
  number,
  title,
  description,
  children,
}: {
  number?: string;
  title: string;
  description?: string;
  children: React.ReactNode;
}) {
  return (
    <section className="rounded-md border border-border bg-input p-5 sm:p-7">
      <header className="mb-6">
        {number ? <p className="font-headings text-sm text-accent italic">{number}</p> : null}
        <h2 className="font-headings text-xl font-bold tracking-tight text-foreground">{title}</h2>
        {description ? <p className="mt-1 text-sm text-muted-foreground">{description}</p> : null}
      </header>
      <div className="space-y-5">{children}</div>
    </section>
  );
}
