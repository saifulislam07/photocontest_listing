<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkViewLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['viewed_on' => 'date'];
    }

    public function contest()
    {
        return $this->belongsTo(Contest::class);
    }
}
