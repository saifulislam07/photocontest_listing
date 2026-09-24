<?php

namespace App\Services\ContestImport;

use Carbon\CarbonImmutable;

/**
 * A contest as read from an external site, before it becomes a Contest.
 *
 * A list page gives the basics; ContestSource::withDetails() fills in what
 * only the contest's own page has (full description, prizes, eligibility,
 * usage rights, website, large image) and sets $detailed.
 *
 * The fee stays as the site wrote it; ContestImporter turns it into
 * entry_fee + currency and decides whether it is clear enough to publish.
 */
final class ScrapedContest
{
    /**
     * @param  string  $sourceUrl  The contest's page on the source site; the identity used for dedup.
     * @param  list<string>  $themes
     */
    public function __construct(
        public readonly string $sourceUrl,
        public readonly string $title,
        public readonly ?CarbonImmutable $deadline = null,
        public readonly ?string $submissionUrl = null,
        public readonly ?string $organizer = null,
        public readonly ?string $entryFeeText = null,
        public readonly ?string $prize = null,
        public readonly ?string $summary = null,
        public readonly array $themes = [],
        public readonly ?string $imageUrl = null,
        public readonly ?string $officialUrl = null,
        public readonly ?string $teaser = null,
        public readonly ?string $description = null,
        public readonly ?string $prizes = null,
        public readonly ?string $eligibility = null,
        public readonly ?string $usageRights = null,
        /** @var array<string, string> any other "Heading" => text sections of the detail page */
        public readonly array $otherSections = [],
        public readonly bool $detailed = false,
    ) {}

    /** A copy with some fields replaced. */
    public function with(mixed ...$changes): self
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
