import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";

import { cn } from "@/lib/utils";

/**
 * The Banani "contest listing — list view" design, reproduced exactly with its
 * own demo content (brand, contests, figures, photos). It is a design
 * reference, not real data, so it must never be indexed; the live listing is
 * /contests.
 *
 * It carries its own masthead and footer, so `data-standalone-page` hides the
 * site chrome (see globals.css), and it pins the light palette so it looks the
 * same whatever the viewer's colour scheme.
 */
export const metadata: Metadata = {
  title: "Contest listing — design preview",
  robots: { index: false, follow: false },
};

const PALETTE = {
  "--background": "#faf7f1",
  "--foreground": "#191510",
  "--border": "#e6ddc9",
  "--input": "#ffffff",
  "--secondary": "#efe7d3",
  "--muted-foreground": "#8b8070",
  "--accent": "#c24a2b",
  "--accent-foreground": "#fff9f0",
  "--gold": "#9a7b2e",
  "--ink": "#221d14",
  "--ink-foreground": "#faf7f1",
  "--paper": "#f3eddd",
  "--moss": "#4a5240",
  colorScheme: "light",
} as React.CSSProperties;

const CONTESTS = [
  {
    type: "Juried Award",
    badge: "bg-foreground text-background",
    title: "International Portrait Prize XII",
    by: "LUCIE FOUNDATION",
    note: "Chaired by Dawoud Bey · 3 winners + 40 finalists",
    prize: "$12,000",
    deadline: "Nov 24 · 6 days",
    fee: "$25",
    entries: "3,842",
  },
  {
    type: "Grant · No fee",
    badge: "bg-moss text-background",
    title: "Field Notes: Landscape Grant",
    by: "EXPEDITION PARTNERS",
    note: "Project-based · 12 images + statement required",
    prize: "$8,000",
    deadline: "Nov 20 · 2 days",
    fee: "Free",
    entries: "1,109",
  },
  {
    type: "Closing soon",
    badge: "bg-accent text-accent-foreground",
    title: "New Narratives — Open Call",
    by: "FOAM AMSTERDAM",
    note: "Guest editor: Foam Magazine · Under-35 focus",
    prize: "$5,000",
    deadline: "Nov 18 · 38 hrs",
    fee: "$15",
    entries: "5,470",
    urgent: true,
  },
  {
    type: "Sponsored",
    badge: "bg-gold text-background",
    title: "Chroma Fashion Challenge",
    by: "STUDIO BRAND AWARD",
    note: "Judged by Campbell Addy + brand team",
    prize: "$10,000",
    deadline: "Dec 02 · 14 days",
    fee: "$10",
    entries: "2,318",
  },
  {
    type: "Analog only",
    badge: "bg-background text-foreground border border-border",
    title: "Silver Halide Annual VI",
    by: "ANALOG SOCIETY",
    note: "Film only · Lab scans accepted · Darkroom prize",
    prize: "$3,500",
    deadline: "Dec 08 · 20 days",
    fee: "$18",
    entries: "4,901",
  },
  {
    type: "Juried Award",
    badge: "bg-foreground text-background",
    title: "Witness Documentary Prize",
    by: "WORLD PRESS PARTNERS",
    note: "Story of 8–15 images · Ethics review included",
    prize: "$15,000",
    deadline: "Dec 15 · 27 days",
    fee: "$35",
    entries: "986",
  },
];

const SPRINTS = [
  { image: "/design/sprint-golden.jpg", title: "Golden Hour — Daily sprint", meta: "Closes tonight 23:59 · $250 + feature", count: "812 today" },
  { image: "/design/sprint-mono.jpg", title: "Mono Monday — Best black & white", meta: "Closes in 2 days · $500 · Free entry", count: "1,204 entered" },
  { image: "/design/sprint-street.jpg", title: "Frame the Street — Weekly", meta: "Closes Sunday · $1,000 · Guest judge: Fan Ho Estate", count: "2,930 entered" },
];

const WINNERS = [
  { image: "/design/winner-dunes.jpg", title: "Dune Study II", name: "Amara Okafor", award: "Desert Light Award ’25" },
  { image: "/design/winner-nets.jpg", title: "Last Nets", name: "Jonas Lindqvist", award: "Documentary Prize ’25" },
  { image: "/design/winner-shibuya.jpg", title: "Shibuya Rain", name: "Yuki Tanaka", award: "Street Weekly #41" },
  { image: "/design/winner-concrete.jpg", title: "Concrete Hymn", name: "Elena Petrova", award: "Architecture Open ’25" },
];

const CATEGORIES = ["Portrait", "Landscape", "Street", "Documentary", "Fashion", "Architecture", "Analog only"];

const container = "mx-auto max-w-360 px-4 sm:px-6 lg:px-10";

export default function ContestListingPreview() {
  return (
    <div data-standalone-page style={PALETTE} className="bg-background font-body text-foreground">
      <Masthead />
      <Hero />
      <FilterBar />

      <div className={cn(container, "pt-10")}>
        <ClosingSoon />
        <JudgingBanner />
        <QuickWins />
        <Winners />
      </div>

      <Footer />
    </div>
  );
}

function Masthead() {
  return (
    <header className="border-b border-border bg-background">
      <div className={cn(container, "pt-4")}>
        <div className="flex items-center justify-between gap-4 text-xs tracking-wide text-muted-foreground">
          <p>Vol. XIV — Autumn Awards Season</p>
          <p className="hidden gap-6 sm:flex">
            <span>Open calls: 28</span>
            <span className="font-medium text-accent">$184,500 in prizes this month</span>
          </p>
        </div>

        <div className="flex flex-wrap items-end justify-between gap-x-8 gap-y-4 border-b border-foreground py-5">
          <Link href="/contests/preview" className="flex items-center gap-3">
            <span aria-hidden className="flex size-10 items-center justify-center rounded-xs bg-foreground font-headings text-2xl text-background">
              L
            </span>
            <span>
              <span className="block font-headings text-3xl leading-none font-bold tracking-tight">LUMEN</span>
              <span className="block text-xs font-medium tracking-[0.32em] text-muted-foreground">PHOTO PRIZES</span>
            </span>
          </Link>

          <nav aria-label="Main" className="order-last w-full overflow-x-auto lg:order-none lg:w-auto">
            <ul className="flex items-center gap-8 text-sm font-medium whitespace-nowrap">
              <li>
                <Link href="/contests/preview" aria-current="page" className="underline decoration-accent decoration-2 underline-offset-8">
                  Contests
                </Link>
              </li>
              {["Winners", "Jurors", "Journal", "About"].map((label) => (
                <li key={label}>
                  <Link href="/contests/preview" className="hover:underline hover:decoration-accent hover:decoration-2 hover:underline-offset-8">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>

          <div className="flex w-full items-center gap-3 sm:w-auto">
            <form role="search" className="relative min-w-0 flex-1 sm:w-56 sm:flex-none">
              <label htmlFor="preview-search" className="sr-only">
                Search contests, jurors
              </label>
              <input
                id="preview-search"
                type="search"
                placeholder="Search contests, jurors…"
                className="w-full rounded-sm border border-border bg-input py-2.5 pr-9 pl-4 text-sm placeholder:text-muted-foreground focus:border-foreground focus:outline-none"
              />
              <span aria-hidden className="pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-base leading-none text-muted-foreground">
                ⌕
              </span>
            </form>
            <button type="button" className="shrink-0 rounded-sm bg-foreground px-5 py-2.5 text-sm font-medium text-background">
              Submit work
            </button>
          </div>
        </div>

        <nav aria-label="Sections" className="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
          <ul className="flex items-center gap-8 py-3 text-sm whitespace-nowrap text-muted-foreground">
            <li>
              <span className="border-b-2 border-foreground pb-0.5 font-medium text-foreground">All open calls</span>
            </li>
            {["Juried awards", "Daily & weekly", "Grant & residencies", "Student"].map((label) => (
              <li key={label}>{label}</li>
            ))}
            <li className="ml-auto pl-6 font-medium text-accent">Closing soon →</li>
          </ul>
        </nav>
      </div>
    </header>
  );
}

function Hero() {
  return (
    <section aria-labelledby="hero-title" className="relative isolate w-full overflow-hidden">
      <Image src="/design/hero-autumn.jpg" alt="" fill priority sizes="100vw" className="-z-20 object-cover" />
      <div aria-hidden className="absolute inset-0 -z-10 bg-foreground/60" />

      <p className="absolute top-6 right-4 rounded-xs bg-background/90 px-3 py-1.5 text-xs font-medium sm:right-6 lg:right-10">
        No. 047 — Open for entry
      </p>

      <div className={cn(container, "flex min-h-[520px] items-end pt-24 pb-12 lg:h-[600px]")}>
        <div className="flex w-full flex-col gap-10 lg:flex-row lg:items-end lg:justify-between lg:gap-12">
          <div className="max-w-[680px]">
            <p className="inline-block rounded-xs bg-accent px-3 py-1 text-xs font-medium tracking-wide text-accent-foreground">
              FEATURED JURIED AWARD
            </p>
            <h1
              id="hero-title"
              className="mt-5 font-headings text-5xl leading-[1.02] font-bold tracking-tight text-accent-foreground lg:text-[76px]"
            >
              The Autumn Light Prize for contemporary photography.
            </h1>
            <p className="mt-4 text-lg leading-relaxed text-accent-foreground/70">
              $25,000, a solo show in Arles, and publication in Lumen Annual.
            </p>
            <div className="mt-7 flex flex-wrap items-center gap-5">
              <button type="button" className="rounded-sm bg-accent-foreground px-7 py-3.5 text-sm font-medium text-foreground">
                Enter now — $35
              </button>
              <button
                type="button"
                className="rounded-sm border border-accent-foreground/50 px-7 py-3.5 text-sm font-medium text-accent-foreground"
              >
                Read the brief
              </button>
            </div>
          </div>

          <dl className="flex flex-wrap gap-x-10 gap-y-4 pb-1">
            {[
              ["02:14:08", "days · hrs · min left"],
              ["6,214", "entries so far"],
              ["$25k", "prize pool"],
            ].map(([value, label], index) => (
              <div key={label} className="flex gap-10">
                {index > 0 ? <div aria-hidden className="w-px bg-accent-foreground/20" /> : null}
                <div className="flex flex-col-reverse lg:text-right">
                  <dt className="mt-1 text-sm text-accent-foreground/60">{label}</dt>
                  <dd className="font-headings text-4xl font-bold text-accent-foreground">{value}</dd>
                </div>
              </div>
            ))}
          </dl>
        </div>
      </div>
    </section>
  );
}

function FilterBar() {
  return (
    <div className="border-y border-border bg-paper">
      <div className={cn(container, "flex flex-col gap-4 py-5 xl:flex-row xl:items-center xl:gap-3")}>
        <p className="mr-2 font-headings text-xl whitespace-nowrap italic">Browse the board —</p>

        <div role="group" aria-label="Category" className="flex flex-wrap gap-2">
          <button type="button" aria-pressed="true" className="rounded-full bg-foreground px-4 py-2 text-sm font-medium text-background">
            All (28)
          </button>
          {CATEGORIES.map((label) => (
            <button
              key={label}
              type="button"
              aria-pressed="false"
              className="rounded-full border border-border bg-background px-4 py-2 text-sm hover:border-foreground"
            >
              {label}
            </button>
          ))}
        </div>

        <div className="flex flex-wrap gap-2 whitespace-nowrap xl:ml-auto xl:flex-nowrap">
          {["Prize: Any", "Deadline: Soonest", "Fee: All"].map((label) => (
            <button
              key={label}
              type="button"
              className="flex items-center gap-2 rounded-sm border border-border bg-background px-4 py-2 text-sm"
            >
              {label} <span aria-hidden>▾</span>
            </button>
          ))}
        </div>
      </div>
    </div>
  );
}

function ClosingSoon() {
  return (
    <section aria-labelledby="closing-title">
      <div className="mb-4 flex flex-wrap items-end justify-between gap-4">
        <div className="flex flex-wrap items-baseline gap-x-4 gap-y-1">
          <h2 id="closing-title" className="font-headings text-3xl font-bold tracking-tight">
            Closing soon
          </h2>
          <p className="text-sm text-muted-foreground">8 deadlines within 14 days — don&apos;t sleep on these</p>
        </div>
        <Link href="/contests/preview" className="flex items-center gap-1.5 text-sm font-medium">
          View all 28
          <svg aria-hidden width="16" height="16" viewBox="0 0 24 24">
            <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" d="M5 12h14m-7-7l7 7l-7 7" />
          </svg>
        </Link>
      </div>

      <div aria-hidden className="hidden items-center border-b-2 border-foreground pb-2 text-xs font-medium tracking-wide text-muted-foreground lg:flex">
        <div className="w-30 shrink-0">TYPE</div>
        <div className="flex-1 pr-8">CONTEST</div>
        <div className="w-27.5 shrink-0 text-center">PRIZE</div>
        <div className="w-27.5 shrink-0 text-center">DEADLINE</div>
        <div className="w-22.5 shrink-0 text-center">FEE</div>
        <div className="w-22.5 shrink-0 text-center">ENTRIES</div>
        <div className="w-32.5 shrink-0" />
      </div>

      {CONTESTS.map((contest) => (
        <article
          key={contest.title}
          className={cn(
            "grid grid-cols-4 gap-x-2 gap-y-3 border-b border-border py-4 lg:flex lg:items-center lg:gap-0",
            contest.urgent && "bg-accent/5",
          )}
        >
          <div className="col-span-4 lg:w-30 lg:shrink-0">
            <span className={cn("rounded-xs px-2.5 py-1 text-xs font-medium whitespace-nowrap", contest.badge)}>{contest.type}</span>
          </div>
          <div className="col-span-4 min-w-0 lg:flex-1 lg:pr-8">
            <h3 className="font-headings text-xl leading-tight font-bold">{contest.title}</h3>
            <p className="mt-0.5 text-xs text-muted-foreground">
              BY {contest.by} · {contest.note}
            </p>
          </div>
          <Cell value={contest.prize} label="prize" width="lg:w-27.5" />
          <Cell value={contest.deadline} label="deadline" width="lg:w-27.5" accent={contest.urgent} />
          <Cell value={contest.fee} label="entry fee" width="lg:w-22.5" />
          <Cell value={contest.entries} label="entries" width="lg:w-22.5" muted />
          <div className="col-span-4 flex justify-end gap-2 lg:w-32.5 lg:shrink-0">
            <button type="button" className="flex-1 rounded-sm bg-foreground px-4 py-2 text-sm font-medium text-background lg:flex-none">
              Enter
            </button>
            <button type="button" aria-label={`Save ${contest.title}`} className="rounded-sm border border-border px-3 py-2">
              <svg aria-hidden width="15" height="15" viewBox="0 0 24 24">
                <path
                  fill="none"
                  stroke="currentColor"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="3.2"
                  d="M17 3a2 2 0 0 1 2 2v15a1 1 0 0 1-1.496.868l-4.512-2.578a2 2 0 0 0-1.984 0l-4.512 2.578A1 1 0 0 1 5 20V5a2 2 0 0 1 2-2z"
                />
              </svg>
            </button>
          </div>
        </article>
      ))}
    </section>
  );
}

function Cell({
  value,
  label,
  width,
  accent,
  muted,
}: {
  value: string;
  label: string;
  width: string;
  accent?: boolean;
  muted?: boolean;
}) {
  return (
    <div className={cn("text-center lg:shrink-0", width)}>
      <div
        className={cn(
          muted ? "text-sm text-muted-foreground" : "text-sm font-medium lg:text-base",
          accent && "text-accent",
        )}
      >
        {value}
      </div>
      <div className="text-xs text-muted-foreground">{label}</div>
    </div>
  );
}

function JudgingBanner() {
  return (
    <section className="mt-8 flex flex-col gap-5 rounded-2xl border border-border bg-secondary/60 px-5 py-5 sm:px-8 lg:flex-row lg:items-center lg:gap-8">
      <div className="flex items-start gap-5 lg:flex-1 lg:items-center lg:gap-8">
        <span aria-hidden className="flex size-10 shrink-0 items-center justify-center rounded-full bg-foreground text-background">
          <svg width="18" height="18" viewBox="0 0 24 24">
            <g fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.67">
              <path d="M12 3v18m7-13l3 8a5 5 0 0 1-6 0zV7" />
              <path d="M3 7h1a17 17 0 0 0 8-2a17 17 0 0 0 8 2h1M5 8l3 8a5 5 0 0 1-6 0zV7m2 14h10" />
            </g>
          </svg>
        </span>
        <div>
          <h2 className="font-headings text-lg font-bold">Fair judging, in the open. Every entry seen twice.</h2>
          <p className="mt-0.5 text-sm text-muted-foreground">
            Blind first round · Named final round · Full jury notes published · Image rights stay with you, always.
          </p>
        </div>
      </div>
      <dl className="flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium whitespace-nowrap">
        {[
          ["98k", "photographers"],
          ["42", "pro jurors"],
          ["$1.2M", "paid out"],
        ].map(([value, label]) => (
          <div key={label} className="flex flex-row-reverse items-baseline gap-1.5">
            <dt className="font-normal text-muted-foreground">{label}</dt>
            <dd className="font-headings text-2xl font-bold">{value}</dd>
          </div>
        ))}
      </dl>
      <button
        type="button"
        className="self-start rounded-sm border border-foreground px-5 py-2.5 text-sm font-medium whitespace-nowrap lg:self-auto"
      >
        How judging works
      </button>
    </section>
  );
}

function QuickWins() {
  return (
    <section aria-labelledby="sprints-title" className="mt-10 flex flex-col gap-8 rounded-2xl bg-ink p-5 text-background sm:p-8 lg:flex-row">
      <div className="flex shrink-0 flex-col lg:w-70">
        <p className="text-xs font-medium tracking-[0.24em] text-background/60">QUICK WINS</p>
        <h2 id="sprints-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
          Daily &amp; weekly sprints. Enter in minutes.
        </h2>
        <p className="mt-3 text-sm leading-relaxed text-background/70">
          One photo, one theme, fast judging. Perfect warm-up for the big juried prizes.
        </p>
        <button type="button" className="mt-6 w-fit rounded-sm bg-background px-5 py-3 text-sm font-medium text-foreground">
          See all sprints
        </button>
        <p className="mt-auto flex items-center gap-2 pt-8 text-xs text-background/60">
          <svg aria-hidden width="14" height="14" viewBox="0 0 24 24">
            <path
              fill="none"
              stroke="currentColor"
              strokeLinecap="round"
              strokeLinejoin="round"
              strokeWidth="3.43"
              d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z"
            />
          </svg>
          New theme drops every morning 9AM CET
        </p>
      </div>

      <ol className="flex flex-1 flex-col gap-3">
        {SPRINTS.map((sprint, index) => (
          <li key={sprint.title} className="flex items-center gap-4 rounded-lg bg-background p-3 text-foreground">
            <Image src={sprint.image} alt="" width={72} height={72} className="size-18 shrink-0 rounded-sm object-cover" />
            <span aria-hidden className="hidden w-10 font-headings text-2xl text-muted-foreground/60 italic sm:block">
              {String(index + 1).padStart(2, "0")}
            </span>
            <div className="min-w-0 flex-1">
              <h3 className="font-medium">{sprint.title}</h3>
              <p className="text-sm text-muted-foreground">{sprint.meta}</p>
            </div>
            <span className="hidden text-sm text-muted-foreground xl:block">{sprint.count}</span>
            <button
              type="button"
              className="hidden rounded-sm bg-accent px-5 py-2.5 text-sm font-medium whitespace-nowrap text-accent-foreground sm:block"
            >
              Enter free
            </button>
          </li>
        ))}
      </ol>
    </section>
  );
}

function Winners() {
  return (
    <section aria-labelledby="winners-title" className="mt-12">
      <div className="mb-6 flex flex-wrap items-baseline justify-between gap-4">
        <div>
          <p className="text-xs font-medium tracking-[0.24em] text-accent">FROM THE ARCHIVE</p>
          <h2 id="winners-title" className="mt-2 font-headings text-3xl leading-tight font-bold">
            Recent winners, lasting careers.
          </h2>
          <p className="mt-3 text-sm leading-relaxed text-muted-foreground">
            Winners get published, exhibited and commissioned. Your name could be next.
          </p>
        </div>
        <Link href="/contests/preview" className="text-sm font-medium whitespace-nowrap underline underline-offset-4">
          Browse all winners →
        </Link>
      </div>

      <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
        {WINNERS.map((winner) => (
          <figure key={winner.title}>
            <Image
              src={winner.image}
              alt={`${winner.title} by ${winner.name}`}
              width={600}
              height={800}
              sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw"
              className="h-75 w-full rounded-lg object-cover"
            />
            <figcaption>
              <p className="mt-3 font-headings text-lg leading-tight italic">{winner.title}</p>
              <p className="mt-1 text-sm text-muted-foreground">{winner.name}</p>
              <p className="mt-0.5 text-xs text-muted-foreground/70">{winner.award}</p>
            </figcaption>
          </figure>
        ))}
      </div>
    </section>
  );
}

function Footer() {
  return (
    <footer className="mt-14 bg-foreground text-background">
      <div className={cn(container, "grid gap-10 py-12 md:grid-cols-12 md:gap-8")}>
        <div className="md:col-span-5 lg:col-span-4">
          <p className="font-headings text-4xl leading-tight italic">Never miss a deadline again.</p>
          <form className="mt-5 flex max-w-90">
            <label htmlFor="preview-email" className="sr-only">
              Email address
            </label>
            <input
              id="preview-email"
              type="email"
              placeholder="you@studio.com"
              className="min-w-0 flex-1 rounded-l-sm bg-background/10 px-4 py-3 text-sm text-background placeholder:text-background/60 focus:outline-none"
            />
            <button type="button" className="rounded-r-sm bg-accent px-5 text-sm font-medium text-accent-foreground">
              Subscribe
            </button>
          </form>
          <p className="mt-3 text-xs text-background/50">Join 84,000 photographers. One email per week. No spam.</p>
        </div>

        {[
          { title: "CONTESTS", links: ["All open calls", "Juried awards", "Daily sprints", "Grants"], className: "lg:col-start-6" },
          { title: "COMMUNITY", links: ["Winners", "Jurors", "Journal", "Critique nights"], className: "" },
        ].map((column) => (
          <nav key={column.title} aria-label={`Footer ${column.title.toLowerCase()}`} className={cn("md:col-span-3 lg:col-span-2", column.className)}>
            <p className="mb-3.5 text-xs font-medium tracking-widest text-background/50">{column.title}</p>
            <ul className="flex flex-col gap-2.5 text-sm">
              {column.links.map((label) => (
                <li key={label}>
                  <Link href="/contests/preview" className="hover:underline">
                    {label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        ))}

        <aside className="rounded-lg bg-background p-5 text-foreground md:col-span-12 lg:col-span-3">
          <p className="text-xs tracking-widest text-muted-foreground">PRO TIP FROM JUROR</p>
          <p className="mt-2 font-headings text-lg leading-snug italic">
            “Edit ruthlessly. I’d rather see 3 perfect frames than 20 good ones.”
          </p>
          <p className="mt-2 text-sm text-muted-foreground">— Mariam Haddad, Magnum</p>
        </aside>
      </div>

      <div className="border-t border-background/15">
        <div className={cn(container, "flex flex-col gap-2 py-4 text-xs text-background/50 sm:flex-row sm:justify-between")}>
          <span>© 2026 Lumen Photo Prizes — All rights reserved</span>
          <span>Rules · Fair judging charter · No AI imagery</span>
        </div>
      </div>
    </footer>
  );
}
