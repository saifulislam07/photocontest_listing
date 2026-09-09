<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Retention for the high-volume log tables (plan §6.3).
 *
 * Deletes run in bounded chunks with a pause between them. A single
 * `DELETE FROM ... WHERE created_at < ?` over tens of millions of rows holds a
 * huge transaction open and stalls replication — the reason the plan calls for
 * range partitioning plus DROP PARTITION once these tables are partitioned.
 * Until then, chunked deletes are the safe interim.
 */
class PruneTelemetryLogs extends Command
{
    protected $signature = 'telemetry:prune
        {--chunk=1000 : Rows deleted per statement}
        {--max=200000 : Stop after this many rows per table in one run}
        {--dry-run : Report what would be deleted without deleting}';

    protected $description = 'Delete log rows past their retention window';

    public function handle(): int
    {
        $tables = [
            'api_logs' => (int) config('telemetry.retention.api_logs_days'),
            'contest_view_logs' => (int) config('telemetry.retention.contest_view_logs_days'),
            'link_view_logs' => (int) config('telemetry.retention.link_view_logs_days'),
        ];

        foreach ($tables as $table => $days) {
            if ($days <= 0) {
                $this->components->warn("{$table}: retention disabled, skipping.");

                continue;
            }

            $cutoff = now()->subDays($days);
            // link_view_logs is billing evidence and is dated by viewed_on.
            $column = $table === 'link_view_logs' ? 'viewed_on' : 'created_at';
            $value = $column === 'viewed_on' ? $cutoff->toDateString() : $cutoff->toDateTimeString();

            if ($this->option('dry-run')) {
                $count = DB::table($table)->where($column, '<', $value)->count();
                $this->components->info("{$table}: {$count} row(s) older than {$days} day(s) would be deleted.");

                continue;
            }

            $deleted = $this->prune($table, $column, $value);
            $this->components->info("{$table}: {$deleted} row(s) older than {$days} day(s) deleted.");
        }

        return self::SUCCESS;
    }

    private function prune(string $table, string $column, string $value): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $max = max($chunk, (int) $this->option('max'));
        $deleted = 0;

        while ($deleted < $max) {
            $rows = DB::table($table)->where($column, '<', $value)->limit($chunk)->delete();

            if ($rows === 0) {
                break;
            }

            $deleted += $rows;

            // Let replicas and other writers catch up between chunks.
            usleep(50_000);
        }

        return $deleted;
    }
}
