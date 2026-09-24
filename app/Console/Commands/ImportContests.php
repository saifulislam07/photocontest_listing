<?php

namespace App\Console\Commands;

use App\Services\ContestImport\ContestImporter;
use Illuminate\Console\Command;

/**
 * Pulls new contests from the external sites in config/contest_import.php
 * into the admin list as pending. Scheduled daily in routes/console.php.
 */
class ImportContests extends Command
{
    protected $signature = 'contests:import
        {source? : Source key, e.g. photocontestguru (default: every enabled source)}
        {--dry-run : Fetch and count, but save nothing}
        {--force : Ignore the cooldown left by an earlier block}';

    protected $description = 'Import new contests from external listing sites';

    public function handle(ContestImporter $importer): int
    {
        $keys = $this->argument('source') ? [$this->argument('source')] : $importer->enabledSources();
        $failed = false;

        foreach ($keys as $key) {
            $source = $importer->source($key);
            $this->components->info("{$source->name()}: importing…");

            $run = $importer->import($source, $this->option('dry-run'), $this->option('force'));

            $this->components->twoColumnDetail('Status', $run->status);
            $this->components->twoColumnDetail('Found', (string) $run->found);
            $this->components->twoColumnDetail($this->option('dry-run') ? 'Would create' : 'Created', (string) $run->created);
            $this->components->twoColumnDetail('Published', (string) $run->published);
            $this->components->twoColumnDetail('Held for review', (string) $run->held);
            $this->components->twoColumnDetail('Updated earlier imports', (string) $run->refreshed);
            $this->components->twoColumnDetail('Contest pages read', (string) $run->details_fetched);
            $this->components->twoColumnDetail('Left for the next run', (string) $run->deferred);
            $this->components->twoColumnDetail('Duplicates', (string) $run->duplicates);
            $this->components->twoColumnDetail('Skipped (closed or unusable)', (string) $run->skipped);

            if ($run->error) {
                $this->components->warn($run->error);
            }

            $failed = $failed || in_array($run->status, ['failed', 'blocked'], true);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
