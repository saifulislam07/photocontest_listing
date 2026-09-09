import type { Metadata } from "next";

import { AccountNav } from "@/components/account/AccountNav";

export const metadata: Metadata = {
  // Nothing under /u/ belongs in an index — it is all per-user.
  robots: { index: false, follow: false },
};

/**
 * Everything under /u/ is per-user, so none of it is ever cached.
 * `force-dynamic` states that at the route level rather than leaving it to be
 * inferred from whichever page happens to read the cookie first.
 */
export const dynamic = "force-dynamic";

export default function AccountLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="mx-auto max-w-6xl px-4 py-12">
      <div className="grid gap-10 lg:grid-cols-[200px_minmax(0,1fr)]">
        <AccountNav />
        <div>{children}</div>
      </div>
    </div>
  );
}
