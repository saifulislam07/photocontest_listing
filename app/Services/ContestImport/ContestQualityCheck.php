<?php

namespace App\Services\ContestImport;

/**
 * Decides whether a scraped contest is certain enough to go live without a
 * person reading it. Every issue returned keeps the contest pending, with the
 * reasons shown to the editor.
 */
class ContestQualityCheck
{
    /** Deadlines further out than this are more likely misread than real. */
    private const MAX_DEADLINE_YEARS = 2;

    /** @return list<string> why it needs review; empty when it can be published */
    public function issues(ScrapedContest $contest, ?string $feeIssue): array
    {
        $issues = [];
        $titleLength = mb_strlen($contest->title);

        if ($titleLength < 3 || $titleLength > 200 || preg_match('/&[a-z#0-9]+;|<|>/i', $contest->title)) {
            $issues[] = 'Title looks malformed';
        }

        if (! $contest->deadline) {
            $issues[] = 'No deadline found';
        } elseif ($contest->deadline->isAfter(now()->addYears(self::MAX_DEADLINE_YEARS))) {
            $issues[] = 'Deadline is unusually far away ('.$contest->deadline->toDateString().')';
        }

        $submit = $contest->submissionUrl;
        $submitHost = $submit ? parse_url($submit, PHP_URL_HOST) : null;

        if (! $submit || ! filter_var($submit, FILTER_VALIDATE_URL) || ! $submitHost) {
            $issues[] = 'No valid submission link';
        } elseif ($this->sameSite($submitHost, (string) parse_url($contest->sourceUrl, PHP_URL_HOST))) {
            // It should lead to the organiser, not back to the listing site.
            $issues[] = 'Submission link points back to the listing site';
        }

        if ($contest->detailed && ! $contest->description) {
            $issues[] = 'No description on the contest page';
        }

        if ($feeIssue) {
            $issues[] = $feeIssue;
        }

        return $issues;
    }

    private function sameSite(string $a, string $b): bool
    {
        $strip = fn (string $host) => preg_replace('/^www\./i', '', strtolower($host));

        return $strip($a) === $strip($b);
    }
}
