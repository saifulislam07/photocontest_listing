<?php

namespace App\Services\ContestImport\Contracts;

use App\Services\ContestImport\Exceptions\SourceBlockedException;
use App\Services\ContestImport\PoliteHttpClient;
use App\Services\ContestImport\ScrapedContest;
use RuntimeException;

/**
 * One external site we import contests from.
 *
 * A source only fetches and parses; deduplication, mapping onto Contest,
 * image download, the request budget and the run log belong to
 * ContestImporter, so every site gets them for free. Fetch through the
 * PoliteHttpClient returned by http() so the rate limiting, retries and
 * robots.txt rules apply.
 */
interface ContestSource
{
    /** Stable key stored on contests.source, e.g. "photocontestguru". */
    public function key(): string;

    public function name(): string;

    /** The one client all of this source's requests go through, images included. */
    public function http(): PoliteHttpClient;

    /**
     * Contests currently listed on the site, yielded as they are parsed so a
     * failure halfway through keeps what was already read.
     *
     * @return iterable<ScrapedContest>
     *
     * @throws SourceBlockedException
     */
    public function contests(): iterable;

    /**
     * The listing completed from the contest's own page. The importer decides
     * when this is worth a request. A site without detail pages returns the
     * listing unchanged.
     *
     * @throws SourceBlockedException
     * @throws RuntimeException when the page cannot be fetched or read
     */
    public function withDetails(ScrapedContest $listing): ScrapedContest;
}
