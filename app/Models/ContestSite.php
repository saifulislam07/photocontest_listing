<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContestSite extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_reviewed_at' => 'date',
        ];
    }
}
