<?php

namespace App\Console\Commands;

use App\Jobs\WriteTelemetryRows;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * Drains the Redis telemetry lists into bulk INSERTs (plan §9.1, §9.3).
 *
 * Scheduled every minute. The drain is LRANGE + LTRIM rather than LPOP with a
 * count, because LPOP only accepts a count from Redis 6.2 on and this has to
 * work against older servers too. That pair is only safe with a single
 * consumer — producers just RPUSH to the tail — so the command takes a lock
 * and exits if another run already holds it.
 */
class FlushTelemetryBuffer extends Command
{
    protected $signature = 'telemetry:flush {--table=* : Only flush these tables}';

    protected $description = 'Flush buffered telemetry rows from Redis into the database';

    /** @var array<int, string> */
    private const TABLES = ['contest_view_logs', 'api_logs'];

    public function handle(): int
    {
        if (config('telemetry.buffer.driver') !== 'redis') {
            $this->components->info('Telemetry buffer driver is not "redis" — nothing to flush.');

            return self::SUCCESS;
        }

        $lock = Cache::lock('telemetry:flush', 300);

        if (! $lock->get()) {
            $this->components->warn('Another flush is already running.');

            return self::SUCCESS;
        }

        try {
            foreach ($this->option('table') ?: self::TABLES as $table) {
                $written = $this->flush($table);
                $this->components->info("{$table}: {$written} row(s) flushed.");
            }
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    private function flush(string $table): int
    {
        $redis = Redis::connection(config('telemetry.buffer.connection'));
        $key = config('telemetry.buffer.key_prefix').':'.$table;
        $chunk = max(1, (int) config('telemetry.buffer.chunk'));
        $max = max($chunk, (int) config('telemetry.buffer.max_per_flush'));

        $written = 0;

        while ($written < $max) {
            $payloads = (array) $redis->lrange($key, 0, $chunk - 1);

            if ($payloads === []) {
                break;
            }

            $rows = [];

            foreach ($payloads as $payload) {
                $row = json_decode((string) $payload, true);

                if (is_array($row)) {
                    $rows[] = $row;
                }
            }

            // Insert first, trim second. A crash in between replays the chunk
            // on the next run — duplicated view rows are harmless, lost ones
            // are not.
            WriteTelemetryRows::insert($table, $rows);
            $redis->ltrim($key, count($payloads), -1);

            $written += count($rows);

            // A short read means the buffer is drained; avoid a pointless
            // extra round trip.
            if (count($payloads) < $chunk) {
                break;
            }
        }

        return $written;
    }
}
