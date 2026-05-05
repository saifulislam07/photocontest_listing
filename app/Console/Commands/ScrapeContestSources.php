<?php

namespace App\Console\Commands;

use App\Jobs\ScrapeContestSourceJob;
use App\Models\ContestSource;
use Illuminate\Console\Command;

class ScrapeContestSources extends Command
{
    protected $signature = 'contests:scrape {--sync : Run scraping synchronously instead of dispatching queued jobs}';

    protected $description = 'Dispatch daily scraping jobs for active contest sources';

    public function handle(): int
    {
        ContestSource::where('is_active', true)
            ->get()
            ->each(function (ContestSource $source) {
                $job = new ScrapeContestSourceJob($source);

                $this->option('sync') ? dispatch_sync($job) : dispatch($job);
            });

        $this->info('Scraping jobs dispatched.');

        return self::SUCCESS;
    }
}
