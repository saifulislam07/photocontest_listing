<?php

namespace App\Services\ContestImport;

use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestImportRun;
use App\Models\Tag;
use App\Services\ContestImport\Contracts\ContestSource;
use App\Services\ContestImport\Exceptions\SourceBlockedException;
use App\Services\ContestImport\Exceptions\SourceLayoutChangedException;
use App\Support\Slug;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Runs a ContestSource and turns what it finds into contests.
 *
 * Shared by every source: a per-source lock, the cooldown after a site pushes
 * back, the run log, deduplication and the quality gate.
 *
 * - A contest that passes ContestQualityCheck goes live straight away; one
 *   that does not stays pending, with the reasons in import_notes.
 * - A listing is a duplicate when its source page or its submit link is
 *   already on any contest — soft-deleted ones included, so a contest an
 *   editor deleted does not come back the next day. That is the same "links
 *   must be unique" rule the admin form enforces.
 * - Our own earlier imports are re-read every day and updated (a pending one
 *   may now pass and go live), but only while no editor has touched them, and
 *   a live contest is never overwritten with data that fails the check.
 * - Each contest's own page is read for the full details, within a per-run
 *   request budget: new contests first, then earlier imports whose page is
 *   due a re-read. Whatever does not fit waits for the next day.
 */
class ContestImporter
{
    /** This many unreadable contest pages in a row means the layout changed. */
    private const MAX_DETAIL_FAILURES_IN_A_ROW = 5;

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @var array<string, int> lower-cased category name => id */
    private array $categories = [];

    /** Contest pages this run may still request. */
    private int $detailBudget = 0;

    private int $detailFailures = 0;

    public function __construct(private readonly ContestQualityCheck $quality) {}

    /** @return list<string> keys of sources switched on in config */
    public function enabledSources(): array
    {
        return array_keys(array_filter(
            config('contest_import.sources', []),
            fn (array $source) => $source['enabled'] ?? true,
        ));
    }

    public function source(string $key): ContestSource
    {
        $config = config("contest_import.sources.{$key}")
            ?? throw new InvalidArgumentException("Unknown contest source [{$key}].");

        return app()->make($config['class'], [
            'http' => PoliteHttpClient::make($config['http'] ?? []),
            'config' => $config,
        ]);
    }

    public function cooldownUntil(string $key): ?string
    {
        return Cache::get($this->cooldownKey($key));
    }

    public function import(ContestSource $source, bool $dryRun = false, bool $force = false): ContestImportRun
    {
        $run = new ContestImportRun([
            'source' => $source->key(),
            'found' => 0,
            'created' => 0,
            'duplicates' => 0,
            'skipped' => 0,
            'published' => 0,
            'held' => 0,
            'refreshed' => 0,
            'details_fetched' => 0,
            'deferred' => 0,
            'started_at' => now(),
        ]);

        if (! $force && $until = $this->cooldownUntil($source->key())) {
            return $this->finish($run, 'skipped', "Cooling down until {$until} after the site pushed back.", $dryRun);
        }

        $lock = Cache::lock('contest_import:lock:'.$source->key(), 3600);

        if (! $lock->get()) {
            return $this->finish($run, 'skipped', 'Another import of this source is still running.', $dryRun);
        }

        if (! $dryRun) {
            $run->save();
        }

        try {
            $this->categories = Category::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id])->all();
            $this->detailBudget = (int) (config("contest_import.sources.{$source->key()}.max_details_per_run") ?? 50);
            $this->detailFailures = 0;
            [$new, $known, $blocked] = $this->readListings($source, $run);

            // The site pushed back while we read the list: not one more request.
            if ($blocked) {
                $this->detailBudget = 0;
            }

            // New contests first, so the request budget goes to them.
            foreach ($new as $scraped) {
                if ($this->detailBudget <= 0) {
                    $run->deferred++;

                    continue;
                }

                $this->create($run, $source, $scraped, $dryRun);

                if (! $dryRun) {
                    $run->save();
                }
            }

            foreach ($known as [$contest, $scraped]) {
                $this->refresh($run, $source, $contest, $scraped, $dryRun);
            }

            // What was read before the site pushed back is kept; now stop.
            if ($blocked) {
                throw $blocked;
            }

            return $this->finish($run, 'completed', null, $dryRun);
        } catch (SourceBlockedException $e) {
            $until = now()->addHours((int) config('contest_import.cooldown_hours', 24));
            Cache::put($this->cooldownKey($source->key()), $until->toDateTimeString(), $until);
            Log::warning("Contest import [{$source->key()}] blocked: {$e->getMessage()}");

            return $this->finish($run, 'blocked', $e->getMessage(), $dryRun);
        } catch (Throwable $e) {
            Log::error("Contest import [{$source->key()}] failed: {$e->getMessage()}", ['exception' => $e]);

            return $this->finish($run, 'failed', $e->getMessage(), $dryRun);
        } finally {
            $lock->release();
        }
    }

    /**
     * Every listing on the site, sorted into new contests and our own earlier
     * imports. Closed ones and duplicates are counted and dropped here.
     *
     * @return array{0: list<ScrapedContest>, 1: list<array{0: Contest, 1: ScrapedContest}>, 2: ?SourceBlockedException}
     */
    private function readListings(ContestSource $source, ContestImportRun $run): array
    {
        $new = [];
        $known = [];
        $seen = [];

        try {
            foreach ($source->contests() as $scraped) {
                $run->found++;
                $sourceUrl = $this->url($scraped->sourceUrl);

                // Closed already, or no usable page URL to recognise it by tomorrow.
                if (! $sourceUrl || ($scraped->deadline?->isPast() && ! $scraped->deadline->isToday())) {
                    $run->skipped++;

                    continue;
                }

                $links = array_filter([$sourceUrl, $this->url($scraped->submissionUrl)]);
                $keys = array_map(fn ($url) => mb_strtolower($this->sameLinkKey($url)), $links);

                // Listed twice on the source itself.
                if (array_intersect_key($seen, array_flip($keys))) {
                    $run->duplicates++;

                    continue;
                }

                $seen += array_fill_keys($keys, true);

                if ($existing = $this->earlierImport($source, $sourceUrl)) {
                    $known[] = [$existing, $scraped];
                } elseif ($this->linkExists($links)) {
                    $run->duplicates++;
                } else {
                    $new[] = $scraped;
                }
            }
        } catch (SourceBlockedException $e) {
            return [$new, $known, $e];
        }

        return [$new, $known, null];
    }

    private function create(ContestImportRun $run, ContestSource $source, ScrapedContest $scraped, bool $dryRun): void
    {
        [$scraped, $detailIssue] = $this->withDetails($run, $source, $scraped);
        [$attributes, $issues] = $this->review($scraped, null);

        $contest = new Contest([
            ...$attributes,
            'source' => $source->key(),
            'slug' => Slug::unique(Contest::class, $scraped->title, 'contest'),
        ]);
        $this->applyStatus($contest, $detailIssue ? [...$issues, $detailIssue] : $issues);

        try {
            $this->write($source, $contest, $scraped, $dryRun);
            $run->created++;
            $contest->status === 'published' ? $run->published++ : $run->held++;
        } catch (UniqueConstraintViolationException) {
            $run->duplicates++;
        }
    }

    /**
     * Bring an earlier import up to date with the source, if we still own it.
     * Its contest page is re-read when it never was, or once it is older than
     * detail_refresh_days; otherwise only the list card's fields are updated.
     */
    private function refresh(ContestImportRun $run, ContestSource $source, Contest $contest, ScrapedContest $scraped, bool $dryRun): void
    {
        $untouched = ! $contest->trashed()
            && $contest->import_synced_at
            && $contest->updated_at?->lte($contest->import_synced_at)
            && in_array($contest->status, ['pending', 'published'], true);

        // An editor has taken it over: leave it exactly as it is, and do not
        // spend a request on it.
        if (! $untouched) {
            $run->duplicates++;

            return;
        }

        $refreshDays = (int) config('contest_import.detail_refresh_days', 7);

        if (! $contest->import_detail_at || $contest->import_detail_at->lt(now()->subDays($refreshDays))) {
            if ($this->detailBudget > 0) {
                [$scraped, $detailIssue] = $this->withDetails($run, $source, $scraped);

                // Could not read its page this time: keep what we have.
                if ($detailIssue) {
                    $run->duplicates++;

                    return;
                }
            } else {
                $run->deferred++;
            }
        }

        [$attributes, $issues] = $this->review($scraped, $contest);

        // Live, and the new data is doubtful: keep the version that passed.
        if ($contest->status === 'published' && $issues) {
            $run->duplicates++;

            return;
        }

        $wasPublished = $contest->status === 'published';
        $contest->fill($attributes);
        $this->applyStatus($contest, $issues);
        $changed = $contest->isDirty();

        if (! $changed && ! $scraped->detailed) {
            $run->duplicates++;

            return;
        }

        $this->write($source, $contest, $scraped, $dryRun);

        if (! $changed) {
            $run->duplicates++; // Page re-read, nothing new on it.

            return;
        }

        $run->refreshed++;

        if (! $wasPublished) {
            $contest->status === 'published' ? $run->published++ : $run->held++;
        }
    }

    /**
     * The listing completed from its own page. A page that cannot be read
     * holds the contest back with the reason; several in a row mean the site
     * changed its layout, and the run stops.
     *
     * @return array{0: ScrapedContest, 1: ?string} [contest, why its page could not be read]
     */
    private function withDetails(ContestImportRun $run, ContestSource $source, ScrapedContest $scraped): array
    {
        $this->detailBudget--;

        try {
            $detailed = $source->withDetails($scraped);
            $run->details_fetched++;
            $this->detailFailures = 0;

            return [$detailed, null];
        } catch (SourceBlockedException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            if (++$this->detailFailures >= self::MAX_DETAIL_FAILURES_IN_A_ROW) {
                throw new SourceLayoutChangedException("{$this->detailFailures} contest pages in a row could not be read. Last: {$e->getMessage()}", 0, $e);
            }

            return [$scraped, 'Contest page could not be read: '.$e->getMessage()];
        }
    }

    /**
     * Column values for the contest, and the reasons it cannot go live yet.
     * A listing read without its contest page leaves the fields that only
     * that page has alone on a contest that already has them.
     *
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function review(ScrapedContest $scraped, ?Contest $existing): array
    {
        [$fee, $currency, $feeIssue] = EntryFeeParser::analyse($scraped->entryFeeText);

        $categoryId = collect($scraped->themes)
            ->map(fn ($theme) => $this->categories[mb_strtolower($theme)] ?? null)
            ->first(fn ($id) => $id !== null);

        $attributes = [
            'title' => Str::limit($scraped->title, 250, ''),
            'category_id' => $categoryId ?? $existing?->category_id,
            'organizer' => $scraped->organizer ?? $existing?->organizer,
            'entry_fee' => $fee,
            'currency' => $currency,
            'deadline' => $scraped->deadline?->toDateString(),
            'submission_url' => $this->url($scraped->submissionUrl),
            'source_url' => $this->url($scraped->sourceUrl),
        ];

        if ($scraped->detailed) {
            $attributes += [
                'description' => $this->detailedDescription($scraped),
                'prize' => $scraped->prize,
                'eligibility' => $scraped->eligibility,
                'rules' => $scraped->usageRights ? "Copyright & usage rights:\n{$scraped->usageRights}" : null,
                'official_url' => $this->officialUrl($scraped, $existing),
            ];
        } elseif (! $existing?->import_detail_at) {
            $attributes += [
                'description' => implode("\n\n", array_filter([
                    $scraped->summary,
                    $scraped->entryFeeText ? "Entry fee: {$scraped->entryFeeText}" : null,
                    $scraped->themes ? 'Themes: '.implode(', ', $scraped->themes) : null,
                ])) ?: null,
                'prize' => $scraped->prize,
            ];
        }

        return [$attributes, $this->quality->issues($scraped, $feeIssue)];
    }

    private function detailedDescription(ScrapedContest $scraped): ?string
    {
        $sections = [
            $scraped->teaser,
            $scraped->description,
            $scraped->prizes ? "Prizes:\n{$scraped->prizes}" : null,
        ];

        foreach ($scraped->otherSections as $heading => $text) {
            $sections[] = "{$heading}:\n{$text}";
        }

        $sections[] = $scraped->entryFeeText ? "Entry fee: {$scraped->entryFeeText}" : null;

        return implode("\n\n", array_unique(array_filter($sections))) ?: null;
    }

    /**
     * The organiser's website, unless it is the submit link itself or already
     * on another contest: links must be unique, or the admin form refuses to
     * save the contest later.
     */
    private function officialUrl(ScrapedContest $scraped, ?Contest $existing): ?string
    {
        $official = $this->url($scraped->officialUrl);
        $submission = $this->url($scraped->submissionUrl);

        if (! $official || ($submission && mb_strtolower($this->sameLinkKey($official)) === mb_strtolower($this->sameLinkKey($submission)))) {
            return null;
        }

        $taken = Contest::withTrashed()
            ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
            ->where(fn ($query) => $query
                ->whereIn('source_url', $this->spellings($official))
                ->orWhereIn('submission_url', $this->spellings($official))
                ->orWhereIn('official_url', $this->spellings($official)))
            ->exists();

        return $taken ? null : $official;
    }

    /** One of our own imports of this same listing, if there is one. */
    private function earlierImport(ContestSource $source, string $sourceUrl): ?Contest
    {
        return Contest::withTrashed()
            ->where('source', $source->key())
            ->whereIn('source_url', $this->spellings($sourceUrl))
            ->first();
    }

    /** @param  list<string>  $issues */
    private function applyStatus(Contest $contest, array $issues): void
    {
        $publish = $issues === [] && config('contest_import.auto_publish', true);

        $contest->status = $publish ? 'published' : 'pending';
        $contest->published_at = $publish ? ($contest->published_at ?? now()) : null;
        $contest->import_notes = $issues ? implode('; ', $issues) : null;
    }

    private function write(ContestSource $source, Contest $contest, ScrapedContest $scraped, bool $dryRun): void
    {
        if ($dryRun) {
            return;
        }

        if ($scraped->detailed) {
            $contest->import_detail_at = now();

            if (! $contest->banner_path && $scraped->imageUrl) {
                $contest->banner_path = $this->downloadImage($source, $scraped->imageUrl, $contest->slug);
            }
        }

        // updated_at equal to import_synced_at means "the importer wrote this last".
        $now = now();
        $contest->import_synced_at = $now;
        $contest->updated_at = $now;
        $contest->save();

        if ($scraped->themes) {
            $contest->tags()->sync($this->tagIds($scraped->themes));
        }
    }

    /**
     * The contest's logo, stored like an uploaded banner. A missing or odd
     * image is not worth holding the contest back for, so failures only mean
     * no banner.
     */
    private function downloadImage(ContestSource $source, string $url, string $slug): ?string
    {
        try {
            $response = $source->http()->fetch($url, 'image/webp,image/png,image/jpeg;q=0.9');
        } catch (SourceBlockedException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            Log::info("Contest import: no banner from {$url}: {$e->getMessage()}");

            return null;
        }

        $body = $response->body();
        $extension = self::IMAGE_TYPES[strtolower(trim(Str::before((string) $response->header('Content-Type'), ';')))] ?? null;

        if (! $extension || strlen($body) > self::MAX_IMAGE_BYTES || @getimagesizefromstring($body) === false) {
            return null;
        }

        $path = "contests/imported/{$slug}-".substr(md5($url), 0, 8).".{$extension}";
        Storage::disk('public')->put($path, $body);

        return $path;
    }

    /**
     * @param  list<string>  $themes
     * @return list<int>
     */
    private function tagIds(array $themes): array
    {
        return collect($themes)
            ->map(fn ($name) => Str::limit(trim($name), 100, ''))
            ->filter(fn ($name) => Str::slug($name) !== '')
            ->unique(fn ($name) => Str::slug($name))
            ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->getKey())
            ->values()
            ->all();
    }

    /** @param  list<string>  $links */
    private function linkExists(array $links): bool
    {
        $variants = collect($links)->flatMap($this->spellings(...))->unique()->all();

        return Contest::withTrashed()
            ->where(fn ($query) => $query
                ->whereIn('source_url', $variants)
                ->orWhereIn('submission_url', $variants)
                ->orWhereIn('official_url', $variants))
            ->exists();
    }

    /** Same shape the admin form stores: trimmed, no trailing slash, no utm_* tracking. */
    private function url(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || strlen($url) > 255) {
            return null;
        }

        if ($query = parse_url($url, PHP_URL_QUERY)) {
            parse_str($query, $params);
            $params = array_filter($params, fn ($key) => ! str_starts_with((string) $key, 'utm_'), ARRAY_FILTER_USE_KEY);
            $url = Str::before($url, '?').($params ? '?'.http_build_query($params) : '');
        }

        return rtrim($url, '/');
    }

    /**
     * The same site is often listed as http/https, with or without www, and
     * older rows may keep a trailing slash: every spelling of one link.
     *
     * @return list<string>
     */
    private function spellings(string $url): array
    {
        $rest = $this->sameLinkKey($url);

        return collect(['http://', 'https://', 'http://www.', 'https://www.'])
            ->flatMap(fn ($prefix) => [$prefix.$rest, $prefix.$rest.'/'])
            ->all();
    }

    /** "https://www.Example.com/x" and "http://example.com/x" are the same link. */
    private function sameLinkKey(string $url): string
    {
        return preg_replace('#^https?://(www\.)?#i', '', $url);
    }

    private function finish(ContestImportRun $run, string $status, ?string $error, bool $dryRun): ContestImportRun
    {
        $run->fill(['status' => $status, 'error' => $error, 'finished_at' => now()]);

        if (! $dryRun) {
            $run->save();
        }

        return $run;
    }

    private function cooldownKey(string $key): string
    {
        return "contest_import:cooldown:{$key}";
    }
}
