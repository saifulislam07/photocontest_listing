<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ContestSource;
use App\Models\ScrapedLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class ContestIngestionService
{
    public function ingest(array $payload, ?ContestSource $source = null): Contest
    {
        $title = trim((string) Arr::get($payload, 'title'));
        $organizer = Arr::get($payload, 'organizer');
        $deadline = Arr::get($payload, 'deadline');
        $sourceUrl = Arr::get($payload, 'source_url', Arr::get($payload, 'official_url'));
        $hash = Contest::sourceHash($title, $organizer, $deadline, $sourceUrl);

        $contest = Contest::updateOrCreate(
            ['source_hash' => $hash],
            [
                'contest_source_id' => $source?->id,
                'title' => $title,
                'slug' => $this->uniqueSlug($title, $hash),
                'organizer' => $organizer,
                'deadline' => $deadline,
                'entry_fee' => Arr::get($payload, 'entry_fee', 0),
                'currency' => Arr::get($payload, 'currency', 'USD'),
                'prize' => Arr::get($payload, 'prize'),
                'submission_url' => Arr::get($payload, 'submission_url'),
                'official_url' => Arr::get($payload, 'official_url'),
                'description' => Arr::get($payload, 'description'),
                'rules' => Arr::get($payload, 'rules'),
                'eligibility' => Arr::get($payload, 'eligibility'),
                'source_url' => $sourceUrl,
                'status' => 'pending',
            ]
        );

        ScrapedLog::create([
            'contest_source_id' => $source?->id,
            'contest_id' => $contest->id,
            'source_url' => $sourceUrl,
            'source_hash' => $hash,
            'status' => $contest->wasRecentlyCreated ? 'created' : 'updated',
            'payload' => $payload,
        ]);

        return $contest;
    }

    private function uniqueSlug(string $title, string $hash): string
    {
        $slug = Str::slug($title) ?: 'contest';

        if (! Contest::where('slug', $slug)->exists()) {
            return $slug;
        }

        return $slug.'-'.substr($hash, 0, 8);
    }
}
