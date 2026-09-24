<?php

namespace App\Models;

use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        $flush = fn () => ApiCache::forgetTaxonomy('categories');

        static::saved($flush);
        static::deleted($flush);
    }

    public function contests()
    {
        return $this->hasMany(Contest::class);
    }
}
