<?php

namespace App\Http\Middleware;

use App\Support\TelemetryBuffer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Plan §1.3 (4) — this middleware used to write one api_logs row per request,
 * synchronously. At 2,000 req/s that is 2,000 inserts/s for logging alone.
 *
 * Now: successful requests are sampled (1% by default) and every kept row goes
 * through the telemetry buffer instead of the request path. Errors and slow
 * requests are always kept — those are the rows anyone actually reads.
 */
class LogApiRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            // A 404 from route model binding, a 403 from a policy, an
            // unhandled 500 — these all leave the pipeline as exceptions, not
            // responses. Without this branch the log would contain only the
            // requests that went fine, which is the opposite of useful.
            $this->record($request, $this->statusFor($e), $startedAt);

            throw $e;
        }

        $this->record($request, $response->getStatusCode(), $startedAt);

        return $response;
    }

    private function record(Request $request, int $status, float $startedAt): void
    {
        $durationMs = (int) ((microtime(true) - $startedAt) * 1000);

        if (! $this->shouldLog($status, $durationMs)) {
            return;
        }

        TelemetryBuffer::for('api_logs')->push([
            'user_id' => $request->user()?->id,
            'method' => $request->method(),
            'path' => $request->path(),
            'status_code' => $status,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'duration_ms' => $durationMs,
        ]);
    }

    private function statusFor(Throwable $e): int
    {
        return $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
    }

    private function shouldLog(int $status, int $durationMs): bool
    {
        if (! config('telemetry.api_log.enabled')) {
            return false;
        }

        if ($status >= (int) config('telemetry.api_log.always_log_status_from')) {
            return true;
        }

        if ($durationMs >= (int) config('telemetry.api_log.always_log_slower_than_ms')) {
            return true;
        }

        $rate = (float) config('telemetry.api_log.sample_rate');

        if ($rate >= 1.0) {
            return true;
        }

        return $rate > 0 && mt_rand(1, 1_000_000) <= $rate * 1_000_000;
    }
}
