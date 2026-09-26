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
        <h1 className="font-headings text-3xl font-bold tracking-tight text-foreground">Profile</h1>
        <p className="mt-1 text-sm text-muted-foreground">Your details, password and account.</p>
      </header>

      <ProfileForms user={user} />
    </div>
  );
}
