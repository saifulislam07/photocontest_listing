<?php

namespace App\Services\ContestImport\Sources;

use App\Services\ContestImport\Contracts\ContestSource;
use App\Services\ContestImport\Exceptions\SourceLayoutChangedException;
use App\Services\ContestImport\PoliteHttpClient;
use App\Services\ContestImport\ScrapedContest;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * photocontestguru.com/all-contests/: a paginated WordPress list, 10 cards
 * per page, and one page per contest.
 *
 * The list cards carry the title, deadline, fee, themes and the organiser's
 * submit link. The contest page adds the full description, prizes,
 * eligibility, usage rights, the organiser's website and a 600px logo; the
 * importer decides which contests are worth that extra request.
 *
 * Each list page is checked before any of its cards is handed on: if the
 * markup no longer matches, the run stops rather than publishing half-read
 * contests.
 */
class PhotoContestGuruSource implements ContestSource
{
    private const CARD = '//div[contains(concat(" ", normalize-space(@class), " "), " contest--wrap ")]';

    public function __construct(
        private readonly PoliteHttpClient $http,
        private readonly array $config,
    ) {}

    public function key(): string
    {
        return 'photocontestguru';
    }

    public function name(): string
    {
        return $this->config['name'] ?? 'Photo Contest Guru';
    }

    public function http(): PoliteHttpClient
    {
        return $this->http;
    }

    public function contests(): iterable
    {
        $url = $this->config['start_url'];
        $visited = [];

        while ($url && ! isset($visited[$url]) && count($visited) < (int) ($this->config['max_pages'] ?? 40)) {
            $visited[$url] = true;
            $xpath = $this->load($this->http->get($url));
            $contests = [];

            foreach ($xpath->query(self::CARD) as $card) {
                $contests[] = $this->parseCard($xpath, $card);
            }

            $this->assertLayout($url, $contests, count($visited) === 1);

            yield from array_filter($contests);

            $url = $this->nextPage($xpath, $url);
        }
    }

    public function parseCard(DOMXPath $xpath, DOMElement $card): ?ScrapedContest
    {
        $text = fn (string $query) => $this->clean($xpath->query($query, $card)->item(0)?->textContent);
        $attr = fn (string $query) => trim((string) $xpath->query($query, $card)->item(0)?->nodeValue) ?: null;

        $title = $text('.//*[contains(@class, "contest--title")]');
        $sourceUrl = $attr('.//a[contains(@class, "btn--more")]/@href')
            ?? $attr('.//div[contains(@class, "contest--content")]//a/@href');

        if (! $title || ! $sourceUrl) {
            return null;
        }

        $fields = $this->highlightFields($xpath, $card);
        $teaser = $text('.//*[contains(@class, "contest--teaser")]');
        $excerpt = $text('.//*[contains(@class, "contest--excerpt")]');

        return new ScrapedContest(
            sourceUrl: $sourceUrl,
            title: $title,
            deadline: $this->date($fields['deadline'] ?? null),
            submissionUrl: $attr('.//a[contains(@class, "btn--submit")]/@href'),
            entryFeeText: $fields['entry fee'] ?? null,
            prize: $this->prizeLine($teaser),
            summary: collect([$teaser, $excerpt])->filter()->unique()->implode("\n\n") ?: null,
            themes: isset($fields['theme'])
                ? array_values(array_filter(array_map('trim', explode(',', $fields['theme']))))
                : [],
            imageUrl: $attr('.//img[contains(@class, "contest--logo")]/@src'),
            teaser: $teaser,
        );
    }

    public function withDetails(ScrapedContest $listing): ScrapedContest
    {
        return $this->parseDetail($this->http->get($listing->sourceUrl), $listing);
    }

    /**
     * <article class="contest--full">: h1 title, h2 teaser, the highlight list
     * (deadline, fee, website), the description with the large logo, and
     * h3-headed "terms" sections (Prizes, Eligibility, Copyrights, Theme).
     */
    public function parseDetail(string $html, ScrapedContest $listing): ScrapedContest
    {
        $xpath = $this->load($html);
        $article = $xpath->query('//article[contains(@class, "contest--full")]')->item(0);

        if (! $article instanceof DOMElement) {
            throw new SourceLayoutChangedException("No contest found on {$listing->sourceUrl}.");
        }

        $title = $this->clean($xpath->query('.//*[contains(@class, "contest--title")]', $article)->item(0)?->textContent);

        // Guard against reading the wrong page (a redirect, a renamed post).
        if (! $title || $this->comparable($title) !== $this->comparable($listing->title)) {
            throw new SourceLayoutChangedException("{$listing->sourceUrl} shows \"{$title}\", not \"{$listing->title}\".");
        }

        $fields = $this->highlightFields($xpath, $article);
        $website = trim((string) $xpath->query('.//div[contains(@class, "contest--highlight")]//li[strong[starts-with(normalize-space(.), "Website")]]//a/@href', $article)->item(0)?->nodeValue);
        $description = $xpath->query('.//div[contains(@class, "contest--description")]', $article)->item(0);
        $sections = $this->termSections($xpath, $article);
        $themes = array_values(array_filter(array_map(
            fn (DOMNode $a) => $this->clean($a->textContent),
            iterator_to_array($xpath->query('.//div[contains(@class, "contest--terms")]//a[contains(@href, "contest_theme=")]', $article)),
        )));

        $teaser = $this->clean($xpath->query('.//*[contains(@class, "contest--teaser")]', $article)->item(0)?->textContent) ?? $listing->teaser;
        $prizes = $this->takeSection($sections, 'prize');

        return $listing->with(
            deadline: $this->date($fields['deadline'] ?? null) ?? $listing->deadline,
            entryFeeText: $fields['entry fee'] ?? $listing->entryFeeText,
            officialUrl: $website !== '' ? $website : null,
            submissionUrl: trim((string) $xpath->query('.//a[contains(@class, "btn--submit")]/@href', $article)->item(0)?->nodeValue) ?: $listing->submissionUrl,
            teaser: $teaser,
            description: $description ? $this->blockText($description) : null,
            prizes: $prizes,
            prize: $this->prizeLine($teaser) ?? ($prizes ? Str::limit(strtok($prizes, "\n"), 250) : null),
            eligibility: $this->takeSection($sections, 'eligib'),
            usageRights: $this->takeSection($sections, 'copyright'),
            otherSections: array_filter($sections, fn ($text, $heading) => ! str_starts_with(mb_strtolower($heading), 'theme'), ARRAY_FILTER_USE_BOTH),
            themes: $themes ?: $listing->themes,
            imageUrl: trim((string) $xpath->query('.//img[contains(@class, "contest--logo")]/@src', $article)->item(0)?->nodeValue) ?: $listing->imageUrl,
            detailed: true,
        );
    }

    /**
     * <li><strong>Deadline: </strong>11 October 2026</li> => ["deadline" => "11 October 2026"]
     *
     * @return array<string, string>
     */
    private function highlightFields(DOMXPath $xpath, DOMElement $context): array
    {
        $fields = [];

        foreach ($xpath->query('.//div[contains(@class, "contest--highlight")]//li', $context) as $li) {
            $label = $this->clean($xpath->query('./strong', $li)->item(0)?->textContent);

            if ($label) {
                $key = Str::of($label)->before(':')->lower()->trim()->toString();
                $fields[$key] = (string) $this->clean(Str::after($li->textContent, $label));
            }
        }

        return $fields;
    }

    /**
     * The h3-headed blocks of <div class="contest--terms">, as plain text.
     *
     * @return array<string, string> heading (without the colon) => text
     */
    private function termSections(DOMXPath $xpath, DOMElement $article): array
    {
        $terms = $xpath->query('.//div[contains(@class, "contest--terms")]', $article)->item(0);
        $sections = [];
        $heading = null;
        $html = '';

        foreach ($terms?->childNodes ?? [] as $node) {
            if ($node instanceof DOMElement && strtolower($node->nodeName) === 'h3') {
                if ($heading !== null) {
                    $sections[$heading] = $this->htmlToText($html);
                }
                $heading = rtrim((string) $this->clean($node->textContent), ': ');
                $html = '';

                continue;
            }

            $html .= $node->ownerDocument->saveHTML($node);
        }

        if ($heading !== null) {
            $sections[$heading] = $this->htmlToText($html);
        }

        return array_filter($sections, fn (?string $text) => $text !== null && $text !== '');
    }

    /**
     * Remove and return the section whose heading starts with $prefix.
     *
     * @param  array<string, string>  $sections
     */
    private function takeSection(array &$sections, string $prefix): ?string
    {
        foreach ($sections as $heading => $text) {
            if (str_starts_with(mb_strtolower($heading), $prefix)) {
                unset($sections[$heading]);

                return $text;
            }
        }

        return null;
    }

    /** Paragraphs and line breaks kept, images and markup dropped. */
    private function blockText(DOMElement $element): ?string
    {
        $html = '';

        foreach ($element->childNodes as $node) {
            if (! ($node instanceof DOMElement && strtolower($node->nodeName) === 'img')) {
                $html .= $node->ownerDocument->saveHTML($node);
            }
        }

        return $this->htmlToText($html);
    }

    private function htmlToText(string $html): ?string
    {
        $html = preg_replace('#<br\s*/?>\s*#i', "\n", $html);
        $html = preg_replace('#<li[^>]*>#i', "\n- ", $html);
        $html = preg_replace('#</(p|div|h[1-6]|ul|ol|li|blockquote)>#i', "\n\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = array_map(fn ($line) => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line)), explode("\n", $text));
        $text = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));

        return $text === '' ? null : $text;
    }

    /** The teaser is often the prize line ("Total prizes: 5000$"). */
    private function prizeLine(?string $teaser): ?string
    {
        return $teaser && preg_match('/prize|\bwin\b|grant|[$€£]\s?\d/iu', $teaser) ? Str::limit($teaser, 250) : null;
    }

    private function comparable(string $title): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /**
     * Most cards on every page carry a title, link, deadline and submit link.
     * When that stops being true the site's HTML has changed under us.
     *
     * @param  list<?ScrapedContest>  $contests
     */
    private function assertLayout(string $url, array $contests, bool $firstPage): void
    {
        if ($contests === []) {
            if ($firstPage) {
                throw new SourceLayoutChangedException("No contest cards found on {$url}.");
            }

            return;
        }

        $complete = count(array_filter($contests, fn (?ScrapedContest $c) => $c && $c->deadline && $c->submissionUrl));

        if ($complete / count($contests) < 0.5) {
            throw new SourceLayoutChangedException("Only {$complete} of ".count($contests)." cards on {$url} could be fully read.");
        }
    }

    private function nextPage(DOMXPath $xpath, string $current): ?string
    {
        $next = trim((string) $xpath->query('//*[contains(@class, "pagination")]//*[contains(@class, "next")]//a/@href')->item(0)?->nodeValue);

        // Only follow pagination on the same host.
        return $next !== '' && parse_url($next, PHP_URL_HOST) === parse_url($current, PHP_URL_HOST) ? $next : null;
    }

    private function load(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function clean(?string $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }

    private function date(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/\b\d{4}\b/', $value)) {
            return null; // "Rolling", "Ongoing", ...
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
