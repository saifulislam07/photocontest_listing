<?php

namespace App\Models;

use App\Support\WebCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPackage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'has_unlimited_access' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $flush = fn () => WebCache::purge('packages');

        static::saved($flush);
        static::deleted($flush);
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class);
    }
}
