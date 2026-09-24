<?php

/*
|--------------------------------------------------------------------------
| Contest import
|--------------------------------------------------------------------------
|
| External sites we pull contest listings from. Each source is a class
| implementing App\Services\ContestImport\Contracts\ContestSource; adding a
| site means writing that class and registering it below. `http` overrides
| the politeness defaults for that one site.
|
| A contest whose every field was read with certainty (deadline, organiser
| link, a clear fee) is published straight away. Anything doubtful stays
| `pending` in the admin list with the reason, for an editor to check.
|
 */

return [

    'schedule_at'    => env('CONTEST_IMPORT_TIME', '04:17'),

    // false: import everything as pending, publish nothing automatically.
    'auto_publish'   => (bool) env('CONTEST_IMPORT_AUTO_PUBLISH', true),

    // After a site answers 403, keeps answering 429, or its robots.txt
    // disallows us, leave it alone this long before trying again.
    'cooldown_hours' => (int) env('CONTEST_IMPORT_COOLDOWN_HOURS', 24),

    // Each contest's own page is re-read this often, to pick up changes the
    // list card does not show (prizes, description, eligibility).
    'detail_refresh_days' => (int) env('CONTEST_IMPORT_DETAIL_REFRESH_DAYS', 7),

    'http'           => [
        // Identify ourselves honestly so a site owner can reach us rather
        // than block us.
        'user_agent'              => env(
            'CONTEST_IMPORT_USER_AGENT',
            'PhotoContestListingBot/1.0 (+' . env('APP_URL', 'http://localhost') . ')'
        ),
        // Pause between two requests to the same host: the base plus a
        // random jitter, so we never fire at a fixed rhythm.
        'delay_ms'                => (int) env('CONTEST_IMPORT_DELAY_MS', 5000),
        'jitter_ms'               => (int) env('CONTEST_IMPORT_JITTER_MS', 3000),
        'timeout'                 => 20,
        'connect_timeout'         => 10,
        // Retries for 429/503/connection errors, with exponential backoff
        // starting at backoff_ms (or the site's Retry-After, when it sends one).
        'max_retries'             => 3,
        'backoff_ms'              => 30000,
        // A Retry-After longer than this means "come back much later": we
        // stop the run and go into cooldown instead of waiting.
        'max_retry_after_seconds' => 300,
        'respect_robots_txt'      => true,
    ],

    'sources'        => [
        'photocontestguru' => [
            'name'      => 'Photo Contest Guru',
            'class'     => App\Services\ContestImport\Sources\PhotoContestGuruSource::class,
            'enabled'   => (bool) env('CONTEST_IMPORT_PHOTOCONTESTGURU', true),
            'start_url' => 'https://photocontestguru.com/all-contests/',
            // Safety cap; the list is ~9 pages of 10 (82 contests in Sept 2026).
            'max_pages' => 40,
            // Contest pages read per run (each may add one image request).
            // A first import of ~80 contests is spread over two days.
            'max_details_per_run' => 50,
            'http'      => [],
        ],
    ],

];
