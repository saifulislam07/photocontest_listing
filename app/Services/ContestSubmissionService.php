<?php

namespace App\Services;

use App\Models\Contest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Public contest submissions (plan 3.2, 14).
 *
 * The Blade form and the API endpoint both go through here, so the two cannot
 * drift while both front ends exist. When Blade is deleted this class stays
 * exactly as it is.
 */
class ContestSubmissionService
{
    /**
     * A contest whose website is already listed is a duplicate submission —
     * the same contest reaching us twice, not a new one.
     */
    public function isDuplicate(string $website): bool
    {
        return Contest::withTrashed()
            ->where('submission_url', $website)
            ->orWhere('official_url', $website)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data  Validated PublicContestSubmissionRequest data.
     */
    public function submit(array $data, ?UploadedFile $logo = null): Contest
    {
        $contest = new Contest([
            'category_id' => $data['category_id'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'organizer' => $data['organizer'],
            'entry_fee' => ($data['fee_type'] ?? 'free') === 'paid' ? ($data['entry_fee'] ?? 0) : 0,
            // Nullable rules mean validated() simply omits the key when the
            // field was not sent, so every optional field needs ?? here.
            'currency' => ($data['currency'] ?? null) ?: 'USD',
            'prize' => $data['prize'],
            'deadline' => $data['deadline'],
            'submission_url' => $data['website'],
            'official_url' => $data['website'],
            'description' => $this->descriptionWithContact($data),
            'rules' => $this->rulesFromCopyrights($data),
            'eligibility' => $data['eligibility'],
            'seo_title' => ($data['teaser'] ?? null) ?: $data['title'],
            'seo_description' => $data['short_description'],
            'seo_keywords' => $data['teaser'] ?? null,
            'source_url' => ($data['backlink_url'] ?? null) ?: $data['website'],
            // Everything submitted from outside waits for an editor.
            'status' => 'pending',
        ]);

        if ($logo) {
            $contest->banner_path = $logo->store('contests', 'public');
        }

        $contest->save();

        return $contest;
    }

    /**
     * Slugs are unique in the schema, and two contests can genuinely share a
     * title ("Portrait Award 2026" runs every year), so collisions get a
     * numeric suffix rather than an exception.
     */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'contest';
        $slug = $base;
        $suffix = 2;

        while (Contest::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function descriptionWithContact(array $data): string
    {
        return trim($data['description']."\n\nOrganizer contact: {$data['email']}");
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function rulesFromCopyrights(array $data): string
    {
        $backlink = ($data['backlink_url'] ?? null) ?: 'Not provided';

        return trim("Copyrights & Usage Rights:\n{$data['copyrights']}\n\nBacklink:\n{$backlink}");
    }
}
