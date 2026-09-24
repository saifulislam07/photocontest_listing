/**
 * Artwork from the Lumen design, used where a contest or post has no image of
 * its own so image-led sections never render as empty boxes. Served from
 * public/design.
 */
export const HERO_FALLBACK = "/design/hero-autumn.jpg";

const SQUARE = ["/design/sprint-golden.jpg", "/design/sprint-mono.jpg", "/design/sprint-street.jpg"];

const PORTRAIT = [
  "/design/winner-dunes.jpg",
  "/design/winner-nets.jpg",
  "/design/winner-shibuya.jpg",
  "/design/winner-concrete.jpg",
];

export const squareFallback = (index: number) => SQUARE[index % SQUARE.length];

export const portraitFallback = (index: number) => PORTRAIT[index % PORTRAIT.length];
