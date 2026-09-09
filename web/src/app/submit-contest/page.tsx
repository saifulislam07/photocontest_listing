import type { Metadata } from "next";

import { SubmitContestForm } from "@/components/forms/SubmitContestForm";
import { getCategories, getCountries } from "@/lib/queries";

export const revalidate = 3600;

export const metadata: Metadata = {
  title: "Submit a contest",
  description:
    "Run a photography competition? Submit it for editorial review and free listing.",
  alternates: { canonical: "/submit-contest" },
};

export default async function SubmitContestPage() {
  const [{ data: categories }, { data: countries }] = await Promise.all([
    getCategories(),
    getCountries(),
  ]);

  return (
    <div className="mx-auto max-w-2xl px-4 py-12">
      <h1 className="text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
        Submit a contest
      </h1>
      <p className="mt-3 text-slate-600 dark:text-slate-400">
        Listings are free. An editor reviews every submission before it goes
        live, usually within a few working days.
      </p>

      <SubmitContestForm categories={categories} countries={countries} />
    </div>
  );
}
