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

const STEPS = [
  ["Send the details", "Four short sections. Takes about five minutes."],
  ["An editor checks it", "Dates, fees and rules are verified against your site."],
  ["It goes live", "Usually within a few working days, free of charge."],
] as const;

export default async function SubmitContestPage() {
  const [{ data: categories }, { data: countries }] = await Promise.all([
    getCategories(),
    getCountries(),
  ]);

  return (
    <div className="mx-auto max-w-6xl px-4 py-12 sm:py-16">
      <header className="max-w-2xl">
        <p className="text-xs font-medium tracking-[0.24em] text-accent uppercase">For organisers</p>
        <h1 className="mt-2 font-headings text-4xl leading-tight font-bold tracking-tight sm:text-5xl">
          Submit a contest
        </h1>
        <p className="mt-3 text-lg leading-relaxed text-muted-foreground">
          Listings are free. An editor reviews every submission before it goes live, usually within a
          few working days.
        </p>
      </header>

      {/* minmax(0, 1fr) on phones too: a plain grid column will not shrink
          below its widest field (the date input), which pushed the form past
          the screen edge. */}
      <div className="mt-10 grid grid-cols-[minmax(0,1fr)] gap-10 lg:grid-cols-[minmax(0,1fr)_300px]">
        <SubmitContestForm categories={categories} countries={countries} />

        <aside className="space-y-6 lg:sticky lg:top-24 lg:self-start">
          <section className="rounded-md bg-ink p-6 text-ink-foreground">
            <h2 className="font-headings text-lg font-bold">How listing works</h2>
            <ol className="mt-4 space-y-4">
              {STEPS.map(([title, body], index) => (
                <li key={title} className="flex gap-3">
                  <span className="font-headings text-lg text-ink-foreground/50 italic">
                    {String(index + 1).padStart(2, "0")}
                  </span>
                  <div>
                    <p className="text-sm font-medium">{title}</p>
                    <p className="mt-0.5 text-xs leading-relaxed text-ink-foreground/65">{body}</p>
                  </div>
                </li>
              ))}
            </ol>
          </section>

          <section className="rounded-md border border-border p-6">
            <h2 className="font-headings text-lg font-bold">What gets approved</h2>
            <ul className="mt-3 space-y-2 text-sm leading-relaxed text-muted-foreground">
              <li>A clear deadline and entry fee.</li>
              <li>Rules that say who keeps the copyright.</li>
              <li>A working link to the official entry page.</li>
            </ul>
          </section>
        </aside>
      </div>
    </div>
  );
}
