import Image from "next/image";

import { getAdvertisements } from "@/lib/queries";
import { cn } from "@/lib/utils";

/** Placement keys as defined in Admin → Sponsors. */
export type SponsorPlacement =
  | "home_hero"
  | "home_featured"
  | "home_sidebar"
  | "contests_top"
  | "contests_sidebar"
  | "contest_detail_sidebar";

/**
 * Live sponsor ads for one placement, or nothing at all when none are
 * running. `strip` spans the content column; `stack` fits a narrow aside.
 */
export async function SponsorSlot({
  placement,
  layout = "strip",
  className,
}: {
  placement: SponsorPlacement;
  layout?: "strip" | "stack";
  className?: string;
}) {
  const ads = (await getAdvertisements(placement)) ?? [];

  if (ads.length === 0) return null;

  return (
    <aside aria-label="Sponsored" className={cn("rounded-lg border border-border bg-paper p-4", className)}>
      <p className="mb-3 text-[11px] font-medium tracking-[0.24em] text-muted-foreground">SPONSORED</p>
      <ul className={cn("grid gap-3", layout === "strip" && ads.length > 1 && "sm:grid-cols-2 lg:grid-cols-3")}>
        {ads.map((ad) => {
          const body = ad.image_url ? (
            <Image
              src={ad.image_url}
              alt={ad.name}
              width={1200}
              height={300}
              sizes={layout === "stack" ? "320px" : "(max-width: 1024px) 100vw, 900px"}
              className="h-auto w-full rounded-sm object-cover"
            />
          ) : (
            <span className="block rounded-sm bg-background px-4 py-3 font-headings text-lg font-bold">{ad.name}</span>
          );

          return (
            <li key={ad.id}>
              {ad.target_url ? (
                <a
                  href={ad.target_url}
                  target="_blank"
                  rel="sponsored nofollow noopener"
                  className="block transition hover:opacity-90"
                >
                  {body}
                </a>
              ) : (
                body
              )}
            </li>
          );
        })}
      </ul>
    </aside>
  );
}
