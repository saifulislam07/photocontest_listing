<?php

namespace App\Support;

use App\Jobs\WriteTelemetryRows;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Keeps high-volume log writes off the request path (plan §9.1).
 *
 * A row is pushed onto a Redis list and later drained by `telemetry:flush`
 * into a single bulk INSERT, turning ~50,000 individual inserts into ~10 bulk
 * ones. Where Redis is not available the row goes to the queue instead, and
 * in tests it is written straight through so assertions stay simple.
 *
 * Telemetry is never worth failing a user request over: every path here
 * swallows its own errors and logs them.
 */
class TelemetryBuffer
{
    public function __construct(private readonly string $table) {}

    public static function for(string $table): self
    {
        return new self($table);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function push(array $row): void
    {
        try {
            match (config('telemetry.buffer.driver')) {
                'redis' => $this->pushToRedis($row),
                'sync' => WriteTelemetryRows::insert($this->table, [$row]),
                default => WriteTelemetryRows::dispatch($this->table, [$row])
                    ->onQueue(config('telemetry.buffer.queue')),
            };
        } catch (Throwable $e) {
            Log::warning('Telemetry buffer write failed', [
                'table' => $this->table,
                'driver' => config('telemetry.buffer.driver'),
                'exception' => $e->getMessage(),
            ]);
        }
    }

    public function key(): string
    {
        return config('telemetry.buffer.key_prefix').':'.$this->table;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function pushToRedis(array $row): void
    {
        Redis::connection(config('telemetry.buffer.connection'))
            ->rpush($this->key(), json_encode($row, JSON_UNESCAPED_UNICODE));
    }
}
