"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";

import type { User } from "@/lib/types";

type FieldErrors = Record<string, string[]>;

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
      <form method="post" onSubmit={submit} className="space-y-4" noValidate>
        <Banner status={status} savedMessage="Profile saved." />

        <Field label="Name" name="name" defaultValue={user.name} errors={errors.name} required />
        <Field
          label="Email"
          name="email"
          type="email"
          defaultValue={user.email}
          errors={errors.email}
          required
          hint={
            user.email_verified_at
              ? undefined
              : "This address is not verified yet."
          }
        />

        <SubmitButton busy={status.kind === "saving"}>Save changes</SubmitButton>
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
      <form method="post" onSubmit={submit} className="space-y-4" noValidate>
        <Banner status={status} savedMessage="Password updated." />

        <Field
          label="Current password"
          name="current_password"
          type="password"
          autoComplete="current-password"
          errors={errors.current_password}
          required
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

        <SubmitButton busy={status.kind === "saving"}>Update password</SubmitButton>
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
        <button
          type="button"
          onClick={() => setConfirming(true)}
          className="rounded-md border border-rose-300 px-4 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950"
        >
          Delete my account
        </button>
      ) : (
        <form method="post" onSubmit={submit} className="space-y-4" noValidate>
          <Banner status={status} savedMessage="" />

          {/* Requiring the password here is what stops a borrowed session or an
              injected script from deleting the account outright. */}
          <Field
            label="Confirm with your password"
            name="password"
            type="password"
            autoComplete="current-password"
            errors={errors.password}
            required
          />

          <div className="flex gap-2">
            <button
              type="submit"
              disabled={status.kind === "saving"}
              className="rounded-md bg-rose-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-rose-700 disabled:opacity-60"
            >
              {status.kind === "saving" ? "Deleting…" : "Permanently delete"}
            </button>
            <button
              type="button"
              onClick={() => setConfirming(false)}
              className="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
            >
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
      className={`rounded-xl border p-6 ${
        tone === "danger"
          ? "border-rose-200 dark:border-rose-900"
          : "border-slate-200 dark:border-slate-800"
      }`}
    >
      <h2 className="text-lg font-semibold text-slate-900 dark:text-slate-50">{title}</h2>
      <p className="mt-1 mb-5 text-sm text-slate-600 dark:text-slate-400">{description}</p>
      {children}
    </section>
  );
}

function Banner({ status, savedMessage }: { status: Status; savedMessage: string }) {
  if (status.kind === "saved" && savedMessage) {
    return (
      <p className="rounded-md bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
        {savedMessage}
      </p>
    );
  }

  if (status.kind === "error") {
    return (
      <p
        role="alert"
        className="rounded-md bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-950 dark:text-rose-200"
      >
        {status.message}
      </p>
    );
  }

  return null;
}

function SubmitButton({ busy, children }: { busy: boolean; children: React.ReactNode }) {
  return (
    <button
      type="submit"
      disabled={busy}
      className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-60 dark:bg-sky-500 dark:hover:bg-sky-400"
    >
      {busy ? "Saving…" : children}
    </button>
  );
}

function Field({
  label,
  name,
  type = "text",
  defaultValue,
  autoComplete,
  errors,
  required,
  hint,
}: {
  label: string;
  name: string;
  type?: string;
  defaultValue?: string;
  autoComplete?: string;
  errors?: string[];
  required?: boolean;
  hint?: string;
}) {
  const id = `account-${name}`;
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
        required={required}
        autoComplete={autoComplete}
        aria-invalid={hasError}
        aria-describedby={hasError ? `${id}-error` : undefined}
        className={`mt-1 w-full max-w-md rounded-md border px-3 py-2 text-sm outline-none focus:ring-2 dark:bg-slate-950 ${
          hasError
            ? "border-rose-400 focus:border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900"
            : "border-slate-300 focus:border-sky-500 focus:ring-sky-200 dark:border-slate-700 dark:focus:ring-sky-900"
        }`}
      />
      {hasError ? (
        <p id={`${id}-error`} className="mt-1 text-sm text-rose-600 dark:text-rose-400">
          {errors![0]}
        </p>
      ) : hint ? (
        <p className="mt-1 text-xs text-amber-700 dark:text-amber-400">{hint}</p>
      ) : null}
    </div>
  );
}
