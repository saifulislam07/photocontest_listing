<?php

/*
|--------------------------------------------------------------------------
| API rate limits (plan §4.2)
|--------------------------------------------------------------------------
|
| Tiered per caller. Kept in config rather than hard-coded in the provider so
| they can be tuned per environment — an end-to-end suite signs in dozens of
| times a minute, and operations may need to loosen or tighten a limit without
| shipping code.
|
| Values are requests per minute, except `submissions`, which is per hour.
|
*/

return [

    'guest' => (int) env('RATE_LIMIT_GUEST', 60),

    'user' => (int) env('RATE_LIMIT_USER', 180),

    'staff' => (int) env('RATE_LIMIT_STAFF', 300),

    // Credential endpoints, throttled per IP *and* per identity so neither a
    // single attacker rotating emails nor a botnet grinding one account gets
    // through.
    'auth' => (int) env('RATE_LIMIT_AUTH', 5),

    // Unlocking costs the user quota; scraping it does not.
    'unlock' => (int) env('RATE_LIMIT_UNLOCK', 20),

    // Anonymous writes, per hour: cheap to send, expensive to moderate.
    'submissions' => (int) env('RATE_LIMIT_SUBMISSIONS', 10),

];
