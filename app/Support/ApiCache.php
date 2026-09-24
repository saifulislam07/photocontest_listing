<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * The public API caches its read-mostly payloads (home, facets, taxonomy,
 * menus). These are the keys, in one place, so an admin save can clear
 * exactly what it changed and the site reflects it immediately.
 */
class ApiCache
{
    public static function forgetHome(): void
    {
        Cache::forget('api:v1:home');
    }

    public static function forgetFilters(): void
    {
        Cache::forget('api:v1:contest-filters');
    }

    /** @param  'categories'|'countries'  $taxonomy */
    public static function forgetTaxonomy(string $taxonomy): void
    {
        Cache::forget("api:v1:{$taxonomy}");
        Cache::forget("api:v1:{$taxonomy}:counted");

        // Names, slugs and active flags appear in the facets and on the home page.
        self::forgetFilters();
        self::forgetHome();
    }

    public static function forgetMenu(?string $location): void
    {
        if ($location) {
            Cache::forget("api:v1:menu:{$location}");
        }
    }
}
