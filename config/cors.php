<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (plan §4.2)
|--------------------------------------------------------------------------
|
| The React apps are served from their own origins (Next.js public site and
| the Vite admin SPA), so every browser call to /api/* is cross-origin.
| Origins come from CORS_ALLOWED_ORIGINS as a comma separated list — never a
| wildcard, because supports_credentials below makes the cookie-based Sanctum
| flow work and a wildcard origin is invalid with credentials.
|
*/

$origins = array_values(array_filter(
    array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL', ''))))
));

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins,

    // Preview deploys (e.g. Vercel branch URLs) can be matched with a pattern
    // such as '#^https://.*\.vercel\.app$#'.
    'allowed_origins_patterns' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGIN_PATTERNS', '')))
    )),

    'allowed_headers' => ['*'],

    // Headers the browser is allowed to read off the response.
    'exposed_headers' => ['X-RateLimit-Limit', 'X-RateLimit-Remaining', 'Retry-After'],

    'max_age' => (int) env('CORS_MAX_AGE', 3600),

    'supports_credentials' => true,

];
