"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";

type FieldErrors = Record<string, string[]>;

/**
 * The second half of the reset flow.
 *
 * The token comes from the path and the address from the query string, both
 * put there by the mail Laravel sent. The address is shown read-only rather
 * than hidden: a person should be able to see which account they are about to
 * change, and it is not a secret — it was in their own inbox.
 */
export function ResetPasswordForm({ token }: { token: string }) {
  const router = useRouter();
  const searchParams = useSearchParams();
  const email = searchParams.get("email") ?? "";

  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setErrors({});
    setFormError(null);

    const form = new FormData(event.currentTarget);

    try {
      const response = await fetch("/api/auth/reset-password", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          token,
          email: form.get("email"),
          password: form.get("password"),
          password_confirmation: form.get("password_confirmation"),
        }),
      });

      if (response.ok) {
        setDone(true);
        // Every token was revoked server-side, so the only way on is a fresh
        // login.
        setTimeout(() => router.push("/login"), 2000);

        return;
      }

      const payload = await response.json().catch(() => null);

      setErrors(payload?.errors ?? {});
      if (!payload?.errors || Object.keys(payload.errors).length === 0) {
        setFormError(payload?.message ?? "Could not reset your password.");
      }
    } catch {
      setFormError("Network error. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div>
        <h1 className="text-2xl font-semibold text-slate-900 dark:text-slate-50">
          Password updated
        </h1>
        <p className="mt-3 text-slate-600 dark:text-slate-400">
          You have been signed out everywhere. Taking you to the login page…
        </p>
        <Link href="/login" className="mt-6 inline-block text-sm underline underline-offset-4">
          Log in now
        </Link>
      </div>
    );
  }

  return (
    <div>
      <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        Choose a new password
      </h1>
      <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
        Reset links expire, so if this one has, request a fresh one.
      </p>

      <form method="post" onSubmit={submit} className="mt-8 space-y-4" noValidate>
        {formError ? (
          <div
            role="alert"
            className="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-200"
          >
            <p>{formError}</p>
            <Link href="/forgot-password" className="mt-1 inline-block underline underline-offset-4">
              Request a new link
            </Link>
          </div>
        ) : null}

        <Field
          label="Email"
          name="email"
          type="email"
          defaultValue={email}
          readOnly={Boolean(email)}
          errors={errors.email}
        />
        <Field
          label="New password"
          name="password"
          type="password"
          autoComplete="new-password"
          errors={errors.password}
          required
        />
        <Field
          label="Confirm new password"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          errors={errors.password_confirmation}
          required
        />

        <button
          type="submit"
          disabled={busy}
          className="w-full rounded-md bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
        >
          {busy ? "Saving…" : "Reset password"}
        </button>
      </form>
    </div>
  );
}

function Field({
  label,
  name,
  type = "text",
  defaultValue,
  readOnly,
  autoComplete,
  errors,
  required,
}: {
  label: string;
  name: string;
  type?: string;
  defaultValue?: string;
  readOnly?: boolean;
  autoComplete?: string;
  errors?: string[];
  required?: boolean;
}) {
  const id = `reset-${name}`;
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
        defaultValue={defaultValue}
        readOnly={readOnly}
        required={required}
        autoComplete={autoComplete}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        className={`mt-1 w-full rounded-md border px-3 py-2 text-sm outline-none focus:ring-2 dark:bg-slate-950 ${
          readOnly ? "bg-slate-50 text-slate-500 dark:bg-slate-900" : ""
        } ${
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
