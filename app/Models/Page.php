<?php

namespace App\Models;

use App\Support\WebCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        $flush = fn (self $page) => WebCache::purge('pages', "page:{$page->slug}");

        static::saved($flush);
        static::deleted($flush);
    }
}
