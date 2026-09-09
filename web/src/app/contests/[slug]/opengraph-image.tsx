import { ImageResponse } from "next/og";

import { getContestOrNull } from "@/lib/queries";
import { formatDate, formatMoney } from "@/lib/utils";

export const alt = "Photography contest";
export const size = { width: 1200, height: 630 };
export const contentType = "image/png";

/**
 * Social preview card for a contest.
 *
 * Generated rather than designed by hand because there are half a million of
 * these. It deliberately shows the three things that decide whether someone
 * clicks — deadline, entry fee, prize — instead of a logo.
 *
 * The route inherits the page's cache settings, so a card is rendered once and
 * then served from cache; it is not re-rendered per share.
 */
export default async function Image({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const contest = await getContestOrNull(slug);

  const title = contest?.title ?? "Photography contest";
  const organizer = contest?.organizer ?? null;

  /*
   * Satori requires any element with more than one child to declare an
   * explicit display, so every line is composed into a single string here
   * rather than assembled from sibling nodes in the markup.
   */
  const taxonomy = [contest?.category?.name, contest?.country?.name]
    .filter(Boolean)
    .join(" · ");

  const facts = contest
    ? [
        { label: "Deadline", value: formatDate(contest.deadline) },
        { label: "Entry", value: formatMoney(contest.entry_fee, contest.currency) },
        ...(contest.prize ? [{ label: "Prize", value: contest.prize }] : []),
      ]
    : [];

  return new ImageResponse(
    (
      <div
        style={{
          width: "100%",
          height: "100%",
          display: "flex",
          flexDirection: "column",
          justifyContent: "space-between",
          padding: 72,
          backgroundColor: "#0f172a",
          backgroundImage:
            "radial-gradient(circle at 15% 0%, #1e3a5f 0%, transparent 45%)",
          color: "#f8fafc",
          fontFamily: "sans-serif",
        }}
      >
        <div style={{ display: "flex", alignItems: "center", fontSize: 28 }}>
          <span style={{ fontWeight: 600 }}>Photo</span>
          <span style={{ fontWeight: 600, color: "#38bdf8" }}>Contests</span>
        </div>

        <div style={{ display: "flex", flexDirection: "column", gap: 20 }}>
          {taxonomy ? (
            <div style={{ display: "flex", fontSize: 24, color: "#94a3b8" }}>{taxonomy}</div>
          ) : null}

          <div
            style={{
              display: "flex",
              fontSize: title.length > 60 ? 52 : 66,
              fontWeight: 600,
              lineHeight: 1.15,
              // Two lines is all that fits at this size; the rest is clipped
              // rather than allowed to push the facts row off the card.
              overflow: "hidden",
              maxHeight: 190,
            }}
          >
            {title}
          </div>

          {organizer ? (
            <div style={{ display: "flex", fontSize: 26, color: "#cbd5e1" }}>
              {`by ${organizer}`}
            </div>
          ) : null}
        </div>

        <div style={{ display: "flex", gap: 56 }}>
          {facts.map((fact) => (
            <div key={fact.label} style={{ display: "flex", flexDirection: "column", gap: 6 }}>
              <span style={{ fontSize: 20, color: "#94a3b8", textTransform: "uppercase" }}>
                {fact.label}
              </span>
              <span style={{ fontSize: 32, fontWeight: 600 }}>{fact.value}</span>
            </div>
          ))}
        </div>
      </div>
    ),
    size,
  );
}
