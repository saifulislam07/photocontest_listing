<?php

namespace App\Models;

use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['opens_new_tab' => 'boolean'];
    }

    protected static function booted(): void
    {
        $flush = fn (self $item) => ApiCache::forgetMenu(Menu::whereKey($item->menu_id)->value('location'));

        static::saved($flush);
        static::deleted($flush);
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function children()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }
}
