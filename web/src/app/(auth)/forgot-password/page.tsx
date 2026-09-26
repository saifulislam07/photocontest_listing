"use client";

import Link from "next/link";
import { useState } from "react";

import { AuthHeading } from "@/components/forms/AuthHeading";
import { FormAlert, SubmitButton, TextField } from "@/components/forms/ui";

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setBusy(true);

    try {
      await fetch("/api/auth/forgot-password", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email }),
      });
    } finally {
      // Always report success: telling the visitor whether an address exists
      // turns this form into an account enumeration oracle.
      setSent(true);
      setBusy(false);
    }
  }

  if (sent) {
    return (
      <div>
        <AuthHeading eyebrow="Password reset" title="Check your inbox" />
        <div className="mt-6">
          <FormAlert tone="success">If an account exists for {email}, a reset link is on its way.</FormAlert>
        </div>
        <Link href="/login" className="mt-7 inline-block text-sm font-medium underline underline-offset-4">
          ← Back to log in
        </Link>
      </div>
    );
  }

  return (
    <div>
      <AuthHeading eyebrow="Password reset" title="Forgot your password?">
        Enter your email and we&apos;ll send you a link to choose a new one.
      </AuthHeading>

      <form method="post" onSubmit={submit} className="mt-7 space-y-5">
        <TextField
          label="Email"
          name="email"
          type="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          autoComplete="email"
          placeholder="you@studio.com"
        />

        <SubmitButton busy={busy} busyLabel="Sending…" full>
          Send reset link
        </SubmitButton>
      </form>

      <p className="mt-7 border-t border-border pt-5 text-center text-sm text-muted-foreground">
        Remembered it?{" "}
        <Link href="/login" className="font-medium text-foreground underline underline-offset-4">
          Log in
        </Link>
      </p>
    </div>
  );
}
