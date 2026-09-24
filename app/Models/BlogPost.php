<?php

namespace App\Models;

use App\Support\ApiCache;
use App\Support\WebCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
        static::deleted(function (self $post) use ($flush) {
            $flush($post);

            if ($post->featured_image_path) {
                Storage::disk('public')->delete($post->featured_image_path);
            }
        });
    }
}
