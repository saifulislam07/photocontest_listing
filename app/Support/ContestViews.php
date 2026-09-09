<?php

namespace App\Support;

use App\Models\Contest;
use Illuminate\Http\Request;

/**
 * Plan §1.3 (5) — recording a contest view used to be a synchronous INSERT in
 * the middle of rendering the page. It now goes through the telemetry buffer,
 * so the detail page does no write of its own.
 */
class ContestViews
{
    public static function record(Contest $contest, Request $request): void
    {
        if (! config('telemetry.contest_view_log.enabled')) {
            return;
        }

        TelemetryBuffer::for('contest_view_logs')->push([
            'user_id' => $request->user()?->id,
            'contest_id' => $contest->id,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);
    }
}
