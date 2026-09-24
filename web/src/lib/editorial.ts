import { getBlogPosts, getContests, getHome } from "./queries";
import type { Contest } from "./types";

/**
 * Everything the front pages add around the contest list: the hero, the free
 * contests panel and the journal strip. Each source degrades to empty on its
 * own, so one failing call hides a section rather than the page.
 */
export async function getEditorial() {
  const [home, free, posts] = await Promise.all([
    getHome().catch(() => null),
    getContests({ free: true, per_page: 3 }),
    getBlogPosts(),
  ]);

  return {
    featured: home?.featured_contests ?? [],
    slider: home?.slider_contests ?? [],
    deadlineSoon: home?.deadline_soon ?? [],
    free: free.data,
    posts: posts.data.slice(0, 4),
  };
}

/**
 * The hero contest. An editor's pick with artwork wins, then any editor's
 * pick, then anything with artwork — the hero is built around the image.
 */
export function pickHero(featured: Contest[], listed: Contest[] = []): Contest | null {
  const candidates = [...featured, ...listed];
  const picked = candidates.filter((contest) => contest.is_featured);

  return (
    picked.find((contest) => contest.banner_url) ??
    picked[0] ??
    candidates.find((contest) => contest.banner_url) ??
    candidates[0] ??
    null
  );
}
