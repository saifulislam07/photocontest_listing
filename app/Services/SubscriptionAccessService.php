<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\LinkViewLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;

class SubscriptionAccessService
{
    public function canViewSubmissionLink(?User $user, Contest $contest, Request $request): bool
    {
        if ($user && $this->hasUnlimitedSubscription($user)) {
            return true;
        }

        if (! $user && ! $this->guestLinksEnabled()) {
            return false;
        }

        $limit = $this->dailyLimitFor($user);
        $viewsToday = LinkViewLog::query()
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->when(! $user, fn ($query) => $query->whereNull('user_id')->where('ip_address', $request->ip()))
            ->whereDate('viewed_on', today())
            ->count();

        return $viewsToday < $limit;
    }

    public function linkViewStatus(?User $user, Request $request): array
    {
        $unlimited = $user && $this->hasUnlimitedSubscription($user);
        $limit = $unlimited ? null : $this->dailyLimitFor($user);
        $used = LinkViewLog::query()
            ->when($user, fn ($query) => $query->where('user_id', $user->id))
            ->when(! $user, fn ($query) => $query->whereNull('user_id')->where('ip_address', $request->ip()))
            ->whereDate('viewed_on', today())
            ->count();

        return [
            'daily_limit' => $limit,
            'used_today' => $used,
            'remaining' => $unlimited ? null : max(0, $limit - $used),
            'unlimited' => $unlimited,
            'guest_links_enabled' => $user ? true : $this->guestLinksEnabled(),
        ];
    }

    public function recordView(?User $user, Contest $contest, Request $request): void
    {
        LinkViewLog::firstOrCreate([
            'user_id' => $user?->id,
            'contest_id' => $contest->id,
            'ip_address' => $user ? null : $request->ip(),
            'viewed_on' => today()->toDateString(),
        ]);
    }

    private function hasUnlimitedSubscription(User $user): bool
    {
        return $user->subscriptions()
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->whereHas('package', fn ($query) => $query->where('has_unlimited_access', true))
            ->exists();
    }

    private function dailyLimitFor(?User $user): int
    {
        $packageLimit = $user?->subscriptions()
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->with('package')
            ->latest()
            ->first()
            ?->package
            ?->daily_link_view_limit;

        return (int) ($packageLimit ?? SiteSetting::where('key', 'daily_free_link_view_limit')->value('value') ?? 2);
    }

    private function guestLinksEnabled(): bool
    {
        return filter_var(SiteSetting::where('key', 'guest_can_view_links')->value('value') ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
