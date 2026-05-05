<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureContestLinkAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $contest = $request->route('contest');

        if ($contest && ! app(SubscriptionAccessService::class)->canViewSubmissionLink($request->user(), $contest, $request)) {
            return redirect()->route('pricing')->with('status', 'Subscribe to unlock more submission links.');
        }

        return $next($request);
    }
}
