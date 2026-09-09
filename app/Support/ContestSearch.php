<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Plan §1.3 (1) / §8.1 — one place that decides how a contest search is run,
 * so the eventual move to Meilisearch touches this file and nothing else.
 *
 * MySQL gets a FULLTEXT MATCH against contests_fulltext_idx; anything else
 * (sqlite in tests) falls back to LIKE, which is fine on small data.
 */
class ContestSearch
{
    public static function apply(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        if (! in_array($query->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return $query->where('title', 'like', '%'.$term.'%');
        }

        return $query->whereRaw(
            'MATCH(title, organizer, prize) AGAINST (? IN BOOLEAN MODE)',
            [self::toBooleanQuery($term)],
        );
    }

    /**
     * Boolean mode needs the operators stripped or a stray `+`/`-`/`*` from a
     * user turns into a syntax error. Each word gets a trailing `*` so
     * "photo" still matches "photography".
     */
    private static function toBooleanQuery(string $term): string
    {
        $words = preg_split('/\s+/', preg_replace('/[+\-><()~*"@]+/', ' ', $term)) ?: [];

        $words = array_filter($words, fn ($word) => mb_strlen($word) > 0);

        return implode(' ', array_map(fn ($word) => $word.'*', $words));
    }

    /**
     * Ordering by relevance instead of date when the user actually searched.
     */
    public static function orderByRelevance(Builder $query, string $term): Builder
    {
        if (! in_array($query->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return $query;
        }

        return $query->orderByRaw(
            'MATCH(title, organizer, prize) AGAINST (? IN BOOLEAN MODE) DESC',
            [self::toBooleanQuery($term)],
        );
    }
}
