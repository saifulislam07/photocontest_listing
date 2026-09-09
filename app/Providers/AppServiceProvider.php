<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerRateLimiters();
    }

    /**
     * Tiered API rate limits (plan §4.2).
     *
     * A single flat 60/min limit punished signed-in users — one React page
     * fires several parallel requests, so a normal session can exceed it
     * without doing anything unusual.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();

            if ($user?->hasAnyRole(['Super Admin', 'Admin', 'Editor', 'Moderator'])) {
                return Limit::perMinute(300)->by("api:admin:{$user->id}");
            }

            if ($user) {
                return Limit::perMinute(180)->by("api:user:{$user->id}");
            }

            return Limit::perMinute(60)->by('api:ip:'.$request->ip());
        });

        // Credential endpoints are throttled per IP *and* per identity, so one
        // attacker cannot rotate emails from a single IP, and a botnet cannot
        // grind a single account from many IPs.
        RateLimiter::for('auth', function (Request $request) {
            $identity = (string) $request->input('email', $request->ip());

            return [
                Limit::perMinute(5)->by('auth:ip:'.$request->ip()),
                Limit::perMinute(5)->by('auth:id:'.mb_strtolower($identity)),
            ];
        });

        // Anonymous writes (contest submission, newsletter signup) are the
        // spam surface: cheap to send, expensive to moderate.
        RateLimiter::for('submissions', fn (Request $request) => Limit::perHour(10)
            ->by('submissions:'.($request->user()?->id ?? $request->ip())));

        // Unlocking a submission link costs the user quota; scraping it does
        // not, so cap it well below the general read limit.
        RateLimiter::for('unlock', fn (Request $request) => Limit::perMinute(20)
            ->by('unlock:'.($request->user()?->id ?? $request->ip())));
    }
}
