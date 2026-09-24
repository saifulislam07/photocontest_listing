<?php

namespace App\Models;

use App\Support\ApiCache;
use App\Support\WebCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The home payload carries the latest posts.
        $flush = function (self $post) {
            ApiCache::forgetHome();
            WebCache::purge('blog', 'home', "post:{$post->slug}");
        };

        static::saved($flush);
        static::deleted($flush);
    }
}
