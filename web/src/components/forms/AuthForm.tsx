"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";

import { AuthHeading } from "./AuthHeading";
import { FormAlert, SubmitButton, TextField, type FieldErrors } from "./ui";

type Mode = "login" | "register";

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
  const withNext = (path: string) =>
    searchParams.get("next") ? `${path}?next=${encodeURIComponent(next)}` : path;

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
      {mode === "login" ? (
        <AuthHeading eyebrow="Welcome back" title="Log in">
          Your saved contests and daily links are waiting.
        </AuthHeading>
      ) : (
        <AuthHeading eyebrow="Join Lumen" title="Create your account">
          Free accounts include a daily allowance of submission links.
        </AuthHeading>
      )}

      {/* method="post" matters even though JS handles the submit: if someone
          submits before React hydrates, the browser falls back to a native
          submission, and a GET would put their password in the URL — and so
          into history, referrers and access logs. */}
      <form method="post" onSubmit={submit} className="mt-7 space-y-5" noValidate>
        {formError ? <FormAlert tone="error">{formError}</FormAlert> : null}

        {mode === "register" ? (
          <TextField idPrefix="field" label="Name" name="name" autoComplete="name" errors={errors.name} required />
        ) : null}

        <TextField
          idPrefix="field"
          label="Email"
          name="email"
          type="email"
          autoComplete="email"
          placeholder="you@studio.com"
          errors={errors.email}
          required
        />

        <TextField
          idPrefix="field"
          label="Password"
          name="password"
          type="password"
          autoComplete={mode === "login" ? "current-password" : "new-password"}
          errors={errors.password}
          hint={mode === "register" ? "At least 8 characters." : undefined}
          required
        />

        {mode === "login" ? (
          <p className="-mt-2 text-right text-sm">
            <Link href="/forgot-password" className="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline">
              Forgot your password?
            </Link>
          </p>
        ) : (
          <TextField
            idPrefix="field"
            label="Confirm password"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            errors={errors.password_confirmation}
            required
          />
        )}

        <SubmitButton busy={busy} busyLabel={mode === "login" ? "Logging in…" : "Creating account…"} full>
          {mode === "login" ? "Log in" : "Create account"}
        </SubmitButton>
      </form>

      <p className="mt-7 border-t border-border pt-5 text-center text-sm text-muted-foreground">
        {mode === "login" ? (
          <>
            New here?{" "}
            <Link href={withNext("/register")} className="font-medium text-foreground underline underline-offset-4">
              Create an account
            </Link>
          </>
        ) : (
          <>
            Already have an account?{" "}
            <Link href={withNext("/login")} className="font-medium text-foreground underline underline-offset-4">
              Log in
            </Link>
          </>
        )}
      </p>
    </div>
  );
}
