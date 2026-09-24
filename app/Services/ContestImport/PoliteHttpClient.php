<?php

namespace App\Services\ContestImport;

use App\Services\ContestImport\Exceptions\SourceBlockedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * The only way importers talk to other sites, so every source is a good
 * citizen by default:
 *
 *  - one request at a time per host, spaced by a delay plus random jitter;
 *  - an honest User-Agent;
 *  - robots.txt honoured;
 *  - 429/503 and network errors retried with exponential backoff, using the
 *    site's Retry-After when it gives one;
 *  - a 403, a 429 that will not clear, or a very long Retry-After ends the run
 *    (SourceBlockedException) instead of hammering until we are banned.
 */
class PoliteHttpClient
{
    /** @var array<string, float> host => microtime of the last request */
    private array $lastRequestAt = [];

    /** @var array<string, list<array{bool, string}>> host => robots rules */
    private array $robots = [];

    public function __construct(private readonly array $config) {}

    public static function make(array $overrides = []): self
    {
        return new self(array_replace(config('contest_import.http'), $overrides));
    }

    /**
     * @throws SourceBlockedException
     * @throws RuntimeException when the page cannot be fetched after retries
     */
    public function get(string $url): string
    {
        return $this->fetch($url)->body();
    }

    /**
     * The whole response, for callers that need headers too (image downloads).
     *
     * @throws SourceBlockedException
     * @throws RuntimeException when the page cannot be fetched after retries
     */
    public function fetch(string $url, string $accept = 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8'): Response
    {
        if (($this->config['respect_robots_txt'] ?? true) && ! $this->allowedByRobots($url)) {
            throw new SourceBlockedException("robots.txt disallows {$url}");
        }

        return $this->request($url, accept: $accept);
    }

    private function request(string $url, bool $allowMissing = false, string $accept = 'text/plain,*/*;q=0.8'): Response
    {
        $maxRetries = (int) $this->config['max_retries'];

        for ($attempt = 0; ; $attempt++) {
            $this->throttle($url);

            try {
                $response = Http::withHeaders([
                    'User-Agent' => $this->config['user_agent'],
                    'Accept' => $accept,
                    'Accept-Language' => 'en',
                ])
                    ->timeout((int) $this->config['timeout'])
                    ->connectTimeout((int) $this->config['connect_timeout'])
                    ->get($url);
            } catch (ConnectionException $e) {
                if ($attempt >= $maxRetries) {
                    throw new RuntimeException("Could not reach {$url}: {$e->getMessage()}", 0, $e);
                }

                $this->backoff($attempt);

                continue;
            }

            if ($response->successful() || ($allowMissing && $response->status() === 404)) {
                return $response;
            }

            if (in_array($response->status(), [401, 403], true)) {
                throw new SourceBlockedException("{$url} answered {$response->status()}; the site may be blocking us.");
            }

            if (in_array($response->status(), [429, 503], true)) {
                $retryAfter = $this->retryAfterSeconds($response);

                if ($retryAfter !== null && $retryAfter > (int) $this->config['max_retry_after_seconds']) {
                    throw new SourceBlockedException("{$url} asked us to wait {$retryAfter}s.");
                }

                if ($attempt >= $maxRetries) {
                    throw new SourceBlockedException("{$url} kept answering {$response->status()} after {$maxRetries} retries.");
                }

                $retryAfter !== null ? Sleep::for($retryAfter)->seconds() : $this->backoff($attempt);

                continue;
            }

            if ($response->serverError() && $attempt < $maxRetries) {
                $this->backoff($attempt);

                continue;
            }

            throw new RuntimeException("{$url} answered {$response->status()}.");
        }
    }

    /** Wait until this host's delay since our previous request has passed. */
    private function throttle(string $url): void
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $gapMs = (int) $this->config['delay_ms'] + random_int(0, max(0, (int) $this->config['jitter_ms']));

        if (isset($this->lastRequestAt[$host])) {
            $elapsedMs = (int) ((microtime(true) - $this->lastRequestAt[$host]) * 1000);

            if ($elapsedMs < $gapMs) {
                Sleep::for($gapMs - $elapsedMs)->milliseconds();
            }
        }

        $this->lastRequestAt[$host] = microtime(true);
    }

    private function backoff(int $attempt): void
    {
        Sleep::for((int) $this->config['backoff_ms'] * (2 ** $attempt))->milliseconds();
    }

    private function retryAfterSeconds(Response $response): ?int
    {
        $header = trim($response->header('Retry-After'));

        if ($header === '') {
            return null;
        }

        if (ctype_digit($header)) {
            return (int) $header;
        }

        try {
            return max(0, (int) now()->diffInSeconds(Carbon::parse($header), false));
        } catch (\Throwable) {
            return null;
        }
    }

    private function allowedByRobots(string $url): bool
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        $this->robots[$host] ??= $this->robotsRules(($parts['scheme'] ?? 'https').'://'.$host);

        // Longest matching rule wins; on a tie, Allow wins.
        $verdict = true;
        $matched = -1;

        foreach ($this->robots[$host] as [$allow, $pattern]) {
            $regex = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($pattern, '#')).'#';

            if (preg_match($regex, $path) && (strlen($pattern) > $matched || (strlen($pattern) === $matched && $allow))) {
                $verdict = $allow;
                $matched = strlen($pattern);
            }
        }

        return $verdict;
    }

    /** @return list<array{bool, string}> [allow?, path pattern] for our agent */
    private function robotsRules(string $origin): array
    {
        $body = Cache::remember('contest_import:robots:'.md5($origin), now()->addDay(), function () use ($origin) {
            try {
                $response = $this->request($origin.'/robots.txt', allowMissing: true);

                return $response->successful() ? $response->body() : '';
            } catch (RuntimeException) {
                // No readable robots.txt means no restrictions.
                return '';
            }
        });

        $ourAgent = strtolower(strtok($this->config['user_agent'], '/ '));
        $groups = [];
        $agents = [];
        $inRules = false;

        foreach (preg_split('/\R/', $body) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));

            if (! str_contains($line, ':')) {
                continue;
            }

            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);

            if ($field === 'user-agent') {
                // A user-agent line after rules starts a new group.
                if ($inRules) {
                    $agents = [];
                    $inRules = false;
                }
                $agents[] = strtolower($value);

                continue;
            }

            if (in_array($field, ['allow', 'disallow'], true)) {
                $inRules = true;

                if ($value === '') {
                    continue; // "Disallow:" with no path allows everything.
                }

                foreach ($agents as $agent) {
                    $groups[$agent][] = [$field === 'allow', $value];
                }
            }
        }

        // A group naming us replaces the "*" group, as the spec says.
        return $groups[$ourAgent] ?? $groups['*'] ?? [];
    }
}
