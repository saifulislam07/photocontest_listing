<?php

/*
|--------------------------------------------------------------------------
| Telemetry / write-path tuning (plan §9.1)
|--------------------------------------------------------------------------
|
| Contest views and API requests are the two highest-volume writes in the
| system: at 2,000 req/s the naive "one INSERT per request" approach costs
| 2,000 writes/s on its own. These settings control the sampling and
| buffering that keep those writes off the request path.
|
*/

return [

    'api_log' => [
        // Master switch — turn logging off entirely (e.g. when shipping
        // request logs to Loki/ClickHouse from stdout instead).
        'enabled' => env('API_LOG_ENABLED', true),

        // Fraction of successful requests that get logged. Errors and slow
        // requests below are always logged regardless of this rate.
        'sample_rate' => (float) env('API_LOG_SAMPLE_RATE', 0.01),

        // Always log responses at or above this status code.
        'always_log_status_from' => (int) env('API_LOG_ALWAYS_STATUS_FROM', 400),

        // Always log requests slower than this, whatever the sample rate.
        'always_log_slower_than_ms' => (int) env('API_LOG_ALWAYS_SLOWER_THAN_MS', 1000),
    ],

    'contest_view_log' => [
        'enabled' => env('CONTEST_VIEW_LOG_ENABLED', true),
    ],

    'buffer' => [
        /*
        | How buffered rows leave the request:
        |   redis — RPUSH onto a list, flushed by `telemetry:flush` (production)
        |   queue — one queued job per row (no Redis, still off the hot path)
        |   sync  — write immediately (tests, and local dev without Redis)
        */
        'driver' => env('TELEMETRY_BUFFER_DRIVER', 'queue'),

        'connection' => env('TELEMETRY_BUFFER_REDIS_CONNECTION', 'default'),

        'queue' => env('TELEMETRY_BUFFER_QUEUE', 'logs'),

        'key_prefix' => env('TELEMETRY_BUFFER_PREFIX', 'telemetry:buffer'),

        // Rows moved per bulk INSERT during a flush.
        'chunk' => (int) env('TELEMETRY_BUFFER_CHUNK', 1000),

        // Safety valve: stop after this many rows in one flush run so a
        // scheduled minute-by-minute flush can never run unbounded.
        'max_per_flush' => (int) env('TELEMETRY_BUFFER_MAX_PER_FLUSH', 50000),
    ],

    'retention' => [
        'api_logs_days' => (int) env('API_LOG_RETENTION_DAYS', 7),
        'contest_view_logs_days' => (int) env('CONTEST_VIEW_LOG_RETENTION_DAYS', 90),
        'link_view_logs_days' => (int) env('LINK_VIEW_LOG_RETENTION_DAYS', 180),
    ],

];
