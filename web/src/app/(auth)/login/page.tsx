import type { Metadata } from "next";
import { Suspense } from "react";

import { AuthForm } from "@/components/forms/AuthForm";

export const metadata: Metadata = {
  title: "Log in",
  robots: { index: false, follow: false },
};

export default function LoginPage() {
  return (
    // AuthForm reads ?next= via useSearchParams, which needs a Suspense
    // boundary during prerender.
    <Suspense fallback={null}>
      <AuthForm mode="login" />
    </Suspense>
  );
}
