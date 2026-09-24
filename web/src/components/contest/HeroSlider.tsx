"use client";

import { useCallback, useEffect, useRef, useState } from "react";

import { cn } from "@/lib/utils";

const INTERVAL_MS = 7000;

/**
 * Rotates the homepage hero through the contests an editor ticked "Show in
 * the homepage slider". The slides are server-rendered FeaturedHero sections
 * passed in as nodes; this only decides which one is visible.
 *
 * All slides stay in the HTML (crawlable, no layout jump); the hidden ones
 * are `inert` so neither the keyboard nor screen readers reach them.
 * Auto-advance pauses on hover, on keyboard focus and in a background tab,
 * and never starts for visitors who ask for reduced motion.
 */
export function HeroSlider({ slides }: { slides: { id: number; title: string; node: React.ReactNode }[] }) {
  const [active, setActive] = useState(0);
  const [paused, setPaused] = useState(false);
  const [reducedMotion, setReducedMotion] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const count = slides.length;

  const go = useCallback((index: number) => setActive(((index % count) + count) % count), [count]);

  useEffect(() => {
    const query = window.matchMedia("(prefers-reduced-motion: reduce)");
    const update = () => setReducedMotion(query.matches);
    update();
    query.addEventListener("change", update);

    return () => query.removeEventListener("change", update);
  }, []);

  useEffect(() => {
    if (paused || reducedMotion || count < 2) return;

    const timer = setInterval(() => {
      if (!document.hidden) setActive((current) => (current + 1) % count);
    }, INTERVAL_MS);

    return () => clearInterval(timer);
  }, [paused, reducedMotion, count]);

  const button =
    "flex size-10 items-center justify-center rounded-full border border-accent-foreground/40 bg-ink/40 text-accent-foreground backdrop-blur transition hover:border-accent-foreground hover:bg-ink/70";

  return (
    <div
      ref={root}
      role="region"
      aria-roledescription="carousel"
      aria-label="Featured contests"
      className="relative grid bg-ink"
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onFocus={() => setPaused(true)}
      onBlur={(event) => {
        if (!root.current?.contains(event.relatedTarget as Node | null)) setPaused(false);
      }}
      onKeyDown={(event) => {
        if (event.key === "ArrowRight") go(active + 1);
        if (event.key === "ArrowLeft") go(active - 1);
      }}
    >
      {slides.map((slide, index) => (
        <div
          key={slide.id}
          role="group"
          aria-roledescription="slide"
          aria-label={`${index + 1} of ${count}: ${slide.title}`}
          inert={index !== active}
          className={cn(
            // `grid` stretches the slide's section to the tallest slide, so a
            // short title does not leave a bare strip under its photo.
            "grid [grid-area:1/1] transition-opacity duration-700 ease-out motion-reduce:transition-none",
            index === active ? "opacity-100" : "pointer-events-none opacity-0",
          )}
        >
          {slide.node}
        </div>
      ))}

      {count > 1 ? (
        <>
          <div className="absolute top-6 left-4 z-10 flex items-center gap-3 sm:left-6 lg:left-10">
            <button type="button" className={button} onClick={() => go(active - 1)} aria-label="Previous contest">
              <svg aria-hidden width="18" height="18" viewBox="0 0 24 24">
                <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="m15 18l-6-6l6-6" />
              </svg>
            </button>
            <p className="min-w-14 text-center font-headings text-sm text-accent-foreground tabular-nums" aria-live="polite">
              {String(active + 1).padStart(2, "0")} / {String(count).padStart(2, "0")}
            </p>
            <button type="button" className={button} onClick={() => go(active + 1)} aria-label="Next contest">
              <svg aria-hidden width="18" height="18" viewBox="0 0 24 24">
                <path fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="m9 18l6-6l-6-6" />
              </svg>
            </button>
          </div>

          <div className="absolute bottom-4 left-1/2 z-10 flex -translate-x-1/2 gap-2">
            {slides.map((slide, index) => (
              <button
                key={slide.id}
                type="button"
                onClick={() => go(index)}
                aria-label={`Show ${slide.title}`}
                aria-current={index === active ? "true" : undefined}
                className={cn(
                  "h-1.5 rounded-full transition-all",
                  index === active ? "w-8 bg-accent-foreground" : "w-3 bg-accent-foreground/40 hover:bg-accent-foreground/70",
                )}
              />
            ))}
          </div>
        </>
      ) : null}
    </div>
  );
}
