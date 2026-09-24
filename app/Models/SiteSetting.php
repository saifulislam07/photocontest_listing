<?php

namespace App\Models;

use App\Support\WebCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $guarded = [];

    /**
     * Settings are read on hot paths and cached for an hour, so every write —
     * from the admin panel or a seeder — has to drop the cached value.
     */
    protected static function booted(): void
    {
        $forget = function (self $setting) {
            Cache::forget(static::cacheKey($setting->key));
            // Settings reach the site through app-config (website text etc.).
            WebCache::purge('config');
        };

        static::saved($forget);
        static::deleted($forget);
    }

    public static function cacheKey(string $key): string
    {
        return "site-setting:{$key}";
    }

    /**
     * Cached single-setting read. Prefer this over SiteSetting::where(...)
     * anywhere that runs per request.
     */
    public static function cachedValue(string $key, mixed $default = null): mixed
    {
        $value = Cache::remember(
            static::cacheKey($key),
            now()->addHour(),
            fn () => static::query()->where('key', $key)->value('value') ?? '',
        );

        return $value === '' ? $default : $value;
    }
}
