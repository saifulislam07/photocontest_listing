<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Slug
{
    /**
     * A slug from $source that is free in $model's table: "autumn-prize",
     * then "autumn-prize-2", "autumn-prize-3", and so on.
     *
     * Soft-deleted rows still hold their slug under the unique index, so they
     * count as taken.
     *
     * @param  class-string<Model>  $model
     */
    public static function unique(string $model, string $source, string $fallback = 'item'): string
    {
        $base = Str::slug($source) ?: $fallback;
        $query = in_array(SoftDeletes::class, class_uses_recursive($model), true)
            ? $model::withTrashed()
            : $model::query();

        $slug = $base;
        $suffix = 2;

        while ((clone $query)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
