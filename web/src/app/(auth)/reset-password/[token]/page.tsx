import type { Metadata } from "next";
import { Suspense } from "react";

import { ResetPasswordForm } from "@/components/forms/ResetPasswordForm";

export const metadata: Metadata = {
  title: "Reset your password",
  // A reset link is a one-time secret; it has no business in an index.
  robots: { index: false, follow: false },
};

export default async function ResetPasswordPage({
  params,
}: {
  params: Promise<{ token: string }>;
}) {
  const { token } = await params;

  return (
    // The form reads ?email= via useSearchParams, which needs a boundary.
    <Suspense fallback={null}>
      <ResetPasswordForm token={token} />
    </Suspense>
  );
}
