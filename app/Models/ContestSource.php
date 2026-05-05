<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContestSource extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'selectors' => 'array',
            'is_active' => 'boolean',
            'last_scraped_at' => 'datetime',
        ];
    }

    public function contests()
    {
        return $this->hasMany(Contest::class);
    }
}
