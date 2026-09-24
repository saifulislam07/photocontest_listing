<?php

namespace App\Models;

use App\Support\ApiCache;
use App\Support\WebCache;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        $flush = function (self $menu) {
            ApiCache::forgetMenu($menu->location);
            WebCache::purge('menus');

            // A renamed location leaves the old key cached otherwise.
            if ($menu->isDirty('location') || $menu->wasChanged('location')) {
                ApiCache::forgetMenu((string) $menu->getOriginal('location'));
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public function items()
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order');
    }
}
