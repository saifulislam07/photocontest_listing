<?php

namespace App\Models;

use App\Support\ApiCache;
use App\Support\WebCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contest extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'entry_fee' => 'decimal:2',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_slider' => 'boolean',
            'import_synced_at' => 'datetime',
            'import_detail_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The home payload and the facet counts are cached; a contest being
        // published, featured or taken down should show straight away.
        $forget = function (self $contest) {
            ApiCache::forgetHome();
            ApiCache::forgetFilters();
            WebCache::purge('contests', "contest:{$contest->slug}");
        };

        static::saved($forget);
        static::deleted($forget);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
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
