"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";

type Mode = "login" | "register";

type FieldErrors = Record<string, string[]>;

/**
 * Login and registration.
 *
 * Posts to this app's own relay routes, never to Laravel directly, so the
 * token lands in an httpOnly cookie instead of anywhere JavaScript can read it
 * (plan 4.1). Laravel's 422 `errors` object is mapped straight onto the
 * fields — the shape the API already returns is the shape the form wants.
 */
export function AuthForm({ mode }: { mode: Mode }) {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  // Preserved so unlocking a contest sends the user back to that contest.
  const next = searchParams.get("next") ?? "/u/dashboard";

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setErrors({});
    setFormError(null);

    const form = new FormData(event.currentTarget);
    const body = Object.fromEntries(form.entries());

    try {
      const response = await fetch(`/api/auth/${mode}`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body),
      });

      if (response.ok) {
        router.push(next);
        // The header is server-rendered, so it has to be refetched for the
        // signed-in state to show.
        router.refresh();

        return;
      }

      const payload = await response.json().catch(() => null);

      setErrors(payload?.errors ?? {});
      // Field errors are shown inline; only show a form-level message when
      // there are none, or the user sees the same thing twice.
      if (!payload?.errors || Object.keys(payload.errors).length === 0) {
        setFormError(payload?.message ?? "Something went wrong. Please try again.");
      }
    } catch {
      setFormError("Network error. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div>
      <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        {mode === "login" ? "Log in" : "Create your account"}
      </h1>
      <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
        {mode === "login"
          ? "Welcome back. Your saved contests are waiting."
          : "Free accounts include a daily allowance of submission links."}
      </p>

      {/* method="post" matters even though JS handles the submit: if someone
          submits before React hydrates, the browser falls back to a native
          submission, and a GET would put their password in the URL — and so
          into history, referrers and access logs. */}
      <form method="post" onSubmit={submit} className="mt-8 space-y-4" noValidate>
        {formError ? (
          <p
            role="alert"
            className="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-200"
          >
            {formError}
          </p>
        ) : null}

        {mode === "register" ? (
          <Field label="Name" name="name" autoComplete="name" errors={errors.name} required />
        ) : null}

        <Field
          label="Email"
          name="email"
          type="email"
          autoComplete="email"
          errors={errors.email}
          required
        />

        <Field
          label="Password"
          name="password"
          type="password"
          autoComplete={mode === "login" ? "current-password" : "new-password"}
          errors={errors.password}
          required
        />

        {mode === "register" ? (
          <Field
            label="Confirm password"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            errors={errors.password_confirmation}
            required
          />
        ) : null}

        <button
          type="submit"
          disabled={busy}
          className="w-full rounded-md bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
        >
          {busy ? "Please wait…" : mode === "login" ? "Log in" : "Create account"}
        </button>
      </form>

      <div className="mt-6 space-y-2 text-sm text-slate-600 dark:text-slate-400">
        {mode === "login" ? (
          <>
            <p>
              <Link href="/forgot-password" className="underline underline-offset-4">
                Forgot your password?
              </Link>
            </p>
            <p>
              New here?{" "}
              <Link href="/register" className="underline underline-offset-4">
                Create an account
              </Link>
            </p>
          </>
        ) : (
          <p>
            Already have an account?{" "}
            <Link href="/login" className="underline underline-offset-4">
              Log in
            </Link>
          </p>
        )}
      </div>
    </div>
  );
}

function Field({
  label,
  name,
  type = "text",
  autoComplete,
  errors,
  required,
}: {
  label: string;
  name: string;
  type?: string;
  autoComplete?: string;
  errors?: string[];
  required?: boolean;
}) {
  const id = `field-${name}`;
  const hasError = Boolean(errors?.length);

  return (
    <div>
      <label htmlFor={id} className="block text-sm font-medium text-slate-700 dark:text-slate-300">
        {label}
      </label>
      <input
        id={id}
        name={name}
        type={type}
        required={required}
        autoComplete={autoComplete}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        className={`mt-1 w-full rounded-md border px-3 py-2 text-sm outline-none focus:ring-2 dark:bg-slate-950 ${
          hasError
            ? "border-rose-400 focus:border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900"
            : "border-slate-300 focus:border-sky-500 focus:ring-sky-200 dark:border-slate-700 dark:focus:ring-sky-900"
        }`}
      />
      {hasError ? (
        <p id={`${id}-error`} className="mt-1 text-sm text-rose-600 dark:text-rose-400">
          {errors![0]}
        </p>
      ) : null}
    </div>
  );
}
