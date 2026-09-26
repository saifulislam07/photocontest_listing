"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";

import { FormAlert, SubmitButton, TextField, buttonClass, type FieldErrors } from "@/components/forms/ui";
import type { User } from "@/lib/types";

type Status = { kind: "idle" | "saving" } | { kind: "saved" } | { kind: "error"; message: string };

/**
 * Profile, password and account deletion.
 *
 * Three separate forms rather than one: they have different failure modes and
 * different consequences, and a single submit button that might change your
 * password or delete your account is not a kindness.
 */
export function ProfileForms({ user }: { user: User }) {
  return (
    <div className="space-y-10">
      <ProfileDetailsForm user={user} />
      <PasswordForm />
      <DeleteAccountForm />
    </div>
  );
}

function ProfileDetailsForm({ user }: { user: User }) {
  const router = useRouter();
  const [errors, setErrors] = useState<FieldErrors>({});
  const [status, setStatus] = useState<Status>({ kind: "idle" });

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setStatus({ kind: "saving" });
    setErrors({});

    const form = new FormData(event.currentTarget);

    try {
      const response = await fetch("/api/profile", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name: form.get("name"), email: form.get("email") }),
      });

      if (response.ok) {
        setStatus({ kind: "saved" });
        // The header greets the user by name, so it has to re-render.
        router.refresh();

        return;
      }

      const payload = await response.json().catch(() => null);
      setErrors(payload?.errors ?? {});
      setStatus(
        payload?.errors && Object.keys(payload.errors).length > 0
          ? { kind: "idle" }
          : { kind: "error", message: payload?.message ?? "Could not save your profile." },
      );
    } catch {
      setStatus({ kind: "error", message: "Network error. Please try again." });
    }
  }

  return (
    <Card title="Profile" description="Your name and sign-in address.">
      <form method="post" onSubmit={submit} className="max-w-md space-y-5" noValidate>
        <Banner status={status} savedMessage="Profile saved." />

        <TextField idPrefix="account" label="Name" name="name" defaultValue={user.name} autoComplete="name" errors={errors.name} required />
        <TextField
          idPrefix="account"
          label="Email"
          name="email"
          type="email"
          defaultValue={user.email}
          autoComplete="email"
          errors={errors.email}
          required
          hint={
            user.email_verified_at ? undefined : (
              <span className="text-gold">This address is not verified yet.</span>
            )
          }
        />

        <SubmitButton busy={status.kind === "saving"} busyLabel="Saving…">
          Save changes
        </SubmitButton>
      </form>
    </Card>
  );
}

function PasswordForm() {
  const [errors, setErrors] = useState<FieldErrors>({});
  const [status, setStatus] = useState<Status>({ kind: "idle" });

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setStatus({ kind: "saving" });
    setErrors({});

    const element = event.currentTarget;
    const form = new FormData(element);

    try {
      const response = await fetch("/api/password", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          current_password: form.get("current_password"),
          password: form.get("password"),
          password_confirmation: form.get("password_confirmation"),
        }),
      });

      if (response.ok) {
        setStatus({ kind: "saved" });
        element.reset();

        return;
      }

      const payload = await response.json().catch(() => null);
      setErrors(payload?.errors ?? {});
      setStatus(
        payload?.errors && Object.keys(payload.errors).length > 0
          ? { kind: "idle" }
          : { kind: "error", message: payload?.message ?? "Could not change your password." },
      );
    } catch {
      setStatus({ kind: "error", message: "Network error. Please try again." });
    }
  }

  return (
    <Card title="Password" description="Use a password you don't use anywhere else.">
      <form method="post" onSubmit={submit} className="max-w-md space-y-5" noValidate>
        <Banner status={status} savedMessage="Password updated." />

        <TextField
          idPrefix="account"
          label="Current password"
          name="current_password"
          type="password"
          autoComplete="current-password"
          errors={errors.current_password}
          required
        />
        <TextField
          idPrefix="account"
          label="New password"
          name="password"
          type="password"
          autoComplete="new-password"
          errors={errors.password}
          hint="At least 8 characters."
          required
        />
        <TextField
          idPrefix="account"
          label="Confirm new password"
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          errors={errors.password_confirmation}
          required
        />

        <SubmitButton busy={status.kind === "saving"} busyLabel="Saving…">
          Update password
        </SubmitButton>
      </form>
    </Card>
  );
}

function DeleteAccountForm() {
  const router = useRouter();
  const [confirming, setConfirming] = useState(false);
  const [errors, setErrors] = useState<FieldErrors>({});
  const [status, setStatus] = useState<Status>({ kind: "idle" });

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setStatus({ kind: "saving" });
    setErrors({});

    const form = new FormData(event.currentTarget);

    try {
      const response = await fetch("/api/account", {
        method: "DELETE",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ password: form.get("password") }),
      });

      if (response.ok) {
        router.push("/");
        router.refresh();

        return;
      }

      const payload = await response.json().catch(() => null);
      setErrors(payload?.errors ?? {});
      setStatus(
        payload?.errors && Object.keys(payload.errors).length > 0
          ? { kind: "idle" }
          : { kind: "error", message: payload?.message ?? "Could not delete your account." },
      );
    } catch {
      setStatus({ kind: "error", message: "Network error. Please try again." });
    }
  }

  return (
    <Card
      title="Delete account"
      description="This removes your account, saved contests and history. It cannot be undone."
      tone="danger"
    >
      {!confirming ? (
        <button type="button" onClick={() => setConfirming(true)} className={buttonClass("outline-danger")}>
          Delete my account
        </button>
      ) : (
        <form method="post" onSubmit={submit} className="max-w-md space-y-5" noValidate>
          <Banner status={status} savedMessage="" />

          {/* Requiring the password here is what stops a borrowed session or an
              injected script from deleting the account outright. */}
          <TextField
            idPrefix="account"
            label="Confirm with your password"
            name="password"
            type="password"
            autoComplete="current-password"
            errors={errors.password}
            required
          />

          <div className="flex flex-wrap gap-2">
            <SubmitButton busy={status.kind === "saving"} busyLabel="Deleting…" variant="danger">
              Permanently delete
            </SubmitButton>
            <button type="button" onClick={() => setConfirming(false)} className={buttonClass("outline")}>
              Cancel
            </button>
          </div>
        </form>
      )}
    </Card>
  );
}

function Card({
  title,
  description,
  tone = "default",
  children,
}: {
  title: string;
  description: string;
  tone?: "default" | "danger";
  children: React.ReactNode;
}) {
  return (
    <section
      className={`rounded-md border bg-input p-6 sm:p-7 ${
        tone === "danger" ? "border-red-200 dark:border-red-900" : "border-border"
      }`}
    >
      <h2
        className={`font-headings text-xl font-bold tracking-tight ${
          tone === "danger" ? "text-red-800 dark:text-red-300" : "text-foreground"
        }`}
      >
        {title}
      </h2>
      <p className="mt-1 mb-6 text-sm text-muted-foreground">{description}</p>
      {children}
    </section>
  );
}

function Banner({ status, savedMessage }: { status: Status; savedMessage: string }) {
  if (status.kind === "saved" && savedMessage) {
    return <FormAlert tone="success">{savedMessage}</FormAlert>;
  }

  if (status.kind === "error") {
    return <FormAlert tone="error">{status.message}</FormAlert>;
  }

  return null;
}
