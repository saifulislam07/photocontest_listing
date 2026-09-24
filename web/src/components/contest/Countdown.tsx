"use client";

import { useEffect, useState } from "react";

function remaining(deadline: string) {
  // Deadlines are dates; a contest closes at the end of that day.
  const end = new Date(deadline);
  end.setHours(23, 59, 59, 999);

  const minutes = Math.max(0, Math.floor((end.getTime() - Date.now()) / 60_000));
  const pad = (value: number) => String(value).padStart(2, "0");

  return `${pad(Math.floor(minutes / 1440))}:${pad(Math.floor((minutes % 1440) / 60))}:${pad(minutes % 60)}`;
}

/**
 * Days · hours · minutes to the deadline. The page is cached for minutes at a
 * time, so the server value is only a placeholder until this ticks on the
 * client; suppressHydrationWarning covers the unavoidable mismatch.
 */
export function Countdown({ deadline }: { deadline: string }) {
  const [value, setValue] = useState(() => remaining(deadline));

  useEffect(() => {
    const tick = () => setValue(remaining(deadline));
    // Hydration keeps the server's (cached, possibly stale) text; correct it
    // straight away rather than on the first interval.
    const first = setTimeout(tick, 0);
    const timer = setInterval(tick, 30_000);

    return () => {
      clearTimeout(first);
      clearInterval(timer);
    };
  }, [deadline]);

  return (
    <time dateTime={deadline} suppressHydrationWarning>
      {value}
    </time>
  );
}
