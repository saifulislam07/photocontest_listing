<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapedLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
