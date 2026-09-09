<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Bulk-inserts buffered telemetry rows (plan §9.1).
 *
 * Used both as the queued fallback when Redis is not configured and as the
 * insert path for the Redis flush command.
 */
class WriteTelemetryRows implements ShouldQueue
{
    use Queueable;

    /** Telemetry is disposable — never keep retrying a bad batch. */
    public int $tries = 2;

    public function __construct(
        private readonly string $table,
        private readonly array $rows,
    ) {}

    public function handle(): void
    {
        self::insert($this->table, $this->rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public static function insert(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $now = now()->toDateTimeString();

        $rows = array_map(fn (array $row) => $row + [
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows);

        DB::table($table)->insert($rows);
    }
}
