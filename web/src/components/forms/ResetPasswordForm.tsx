"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useState } from "react";

import { AuthHeading } from "./AuthHeading";
import { FormAlert, SubmitButton, TextField, type FieldErrors } from "./ui";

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
        <AuthHeading eyebrow="Password reset" title="Password updated" />
        <div className="mt-6">
          <FormAlert tone="success">You have been signed out everywhere. Taking you to the login page…</FormAlert>
        </div>
        <Link href="/login" className="mt-7 inline-block text-sm font-medium underline underline-offset-4">
          Log in now
        </Link>
      </div>
    );
  }

  return (
    <div>
      <AuthHeading eyebrow="Password reset" title="Choose a new password">
        Reset links expire, so if this one has, request a fresh one.
      </AuthHeading>

      <form method="post" onSubmit={submit} className="mt-7 space-y-5" noValidate>
        {formError ? (
          <FormAlert tone="error">
            <p>{formError}</p>
            <Link href="/forgot-password" className="font-medium underline underline-offset-4">
              Request a new link
            </Link>
          </FormAlert>
        ) : null}

        <TextField
          idPrefix="reset"
          label="Email"
          name="email"
          type="email"
          defaultValue={email}
          readOnly={Boolean(email)}
          errors={errors.email}
        />
        <TextField
          idPrefix="reset"
          label="New password"
          name="password"
          type="password"
          autoComplete="new-password"
          errors={errors.password}
          hint="At least 8 characters."
          required
        />
        <TextField
          idPrefix="reset"
          label="Confirm new password"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          errors={errors.password_confirmation}
          required
        />

        <SubmitButton busy={busy} busyLabel="Saving…" full>
          Reset password
        </SubmitButton>
      </form>
    </div>
  );
}
