<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tells the Next.js site to drop cached pages after content changes.
 *
 * The web app caches API data by tag (contests, menus, blog, config …) for
 * minutes to an hour, so without this an edit in the admin panel stays
 * invisible on the site until the cache expires. Tags are collected during
 * the request and sent in one call once the response has gone out, so a bulk
 * delete of fifty contests is still a single request.
 *
 * Off unless WEB_REVALIDATE_URL and WEB_REVALIDATE_SECRET are set; the secret
 * must match REVALIDATE_SECRET in the web app.
 */
class WebCache
{
    /** @var array<string, true> */
    private static array $pending = [];

    private static bool $scheduled = false;

    public static function purge(string ...$tags): void
    {
        if (! self::enabled()) {
            return;
        }

        foreach ($tags as $tag) {
            self::$pending[$tag] = true;
        }

        if (! self::$scheduled) {
            self::$scheduled = true;
            app()->terminating(fn () => self::flush());
        }
    }

    /** Sends whatever is pending. Called automatically when the request ends. */
    public static function flush(): void
    {
        $tags = array_keys(self::$pending);
        self::$pending = [];
        self::$scheduled = false;

        if ($tags === [] || ! self::enabled()) {
            return;
        }

        try {
            Http::timeout(3)
                ->acceptJson()
                ->post(config('services.web.revalidate_url'), [
                    'secret' => config('services.web.revalidate_secret'),
                    'tags' => $tags,
                ])
                ->throw();
        } catch (\Throwable $e) {
            // The site catches up when its cache expires; an unreachable web
            // app must never break an admin save.
            Log::warning('Web cache purge failed', ['tags' => $tags, 'error' => $e->getMessage()]);
        }
    }

    /** @return list<string> */
    public static function pending(): array
    {
        return array_keys(self::$pending);
    }

    private static function enabled(): bool
    {
        return filled(config('services.web.revalidate_url')) && filled(config('services.web.revalidate_secret'));
    }
}
