<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPackage extends Model
{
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
}
