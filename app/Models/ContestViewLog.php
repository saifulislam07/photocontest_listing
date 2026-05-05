<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContestViewLog extends Model
{
    protected $guarded = [];

    public function contest()
    {
        return $this->belongsTo(Contest::class);
    }
}
