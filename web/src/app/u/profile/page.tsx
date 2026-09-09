import type { Metadata } from "next";
import { redirect } from "next/navigation";

import { ProfileForms } from "@/components/account/ProfileForms";
import { getProfile, requireToken } from "@/lib/account";

export const metadata: Metadata = { title: "Profile" };

export default async function ProfilePage() {
  const token = await requireToken("/u/profile");
  const user = await getProfile(token);

  if (!user) {
    // The cookie survived but the token did not — treat it as signed out.
    redirect("/login?next=/u/profile");
  }

  return (
    <div className="space-y-8">
      <header>
        <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
          Profile
        </h1>
      </header>

      <ProfileForms user={user} />
    </div>
  );
}
