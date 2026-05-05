<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Contest extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'entry_fee' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    public static function sourceHash(string $title, ?string $organizer, ?string $deadline, ?string $sourceUrl): string
    {
        return hash('sha256', Str::lower(trim($title.'|'.$organizer.'|'.$deadline.'|'.$sourceUrl)));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContestSource::class, 'contest_source_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function viewLogs(): HasMany
    {
        return $this->hasMany(ContestViewLog::class);
    }

    public function linkViewLogs(): HasMany
    {
        return $this->hasMany(LinkViewLog::class);
    }
}
