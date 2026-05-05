<?php

namespace App\Jobs;

use App\Models\ContestSource;
use App\Models\ScrapedLog;
use App\Services\ContestIngestionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ScrapeContestSourceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ContestSource $source)
    {
    }

    public function handle(ContestIngestionService $ingestion): void
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'PhotoContestBot/1.0 (+'.config('app.url').')',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])->timeout(20)->get($this->source->url);

            $response->throw();

            $payload = $this->extractGenericPayload($response->body());
            $payload['source_url'] = $this->source->url;

            $ingestion->ingest($payload, $this->source);
            $this->source->update(['last_scraped_at' => now()]);
        } catch (\Throwable $exception) {
            ScrapedLog::create([
                'contest_source_id' => $this->source->id,
                'source_url' => $this->source->url,
                'status' => 'failed',
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function extractGenericPayload(string $html): array
    {
        preg_match('/<title>(.*?)<\/title>/is', $html, $title);

        return [
            'title' => Str::of($title[1] ?? $this->source->name)->squish()->limit(160)->toString(),
            'organizer' => $this->source->name,
            'description' => Str::of(strip_tags($html))->squish()->limit(1000)->toString(),
            'official_url' => $this->source->url,
        ];
    }
}
