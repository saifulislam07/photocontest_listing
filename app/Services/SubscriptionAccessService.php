<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\LinkViewLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SubscriptionAccessService
{
    /**
     * Per-request memo so a single unlock request does not re-run the
     * subscription lookup for canViewSubmissionLink() and then again for
     * linkViewStatus().
     *
     * @var array<string, mixed>
     */
    private array $memo = [];

    public function canViewSubmissionLink(?User $user, Contest $contest, Request $request): bool
    {
        if ($user && $this->hasUnlimitedSubscription($user)) {
            return true;
        }

        if (! $user && ! $this->guestLinksEnabled()) {
            return false;
        }

        // recordView() is a firstOrCreate, so re-opening a contest already
        // unlocked today costs no quota. The gate has to agree, or a user who
        // has spent their quota can no longer reach a link they already paid
        // for.
        if ($this->alreadyViewedToday($user, $contest, $request)) {
            return true;
        }

        return $this->viewsToday($user, $request) < $this->dailyLimitFor($user);
    }

    public function linkViewStatus(?User $user, Request $request): array
    {
        $unlimited = $user && $this->hasUnlimitedSubscription($user);
        $limit = $unlimited ? null : $this->dailyLimitFor($user);
        $used = $this->viewsToday($user, $request);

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
        $log = LinkViewLog::firstOrCreate($this->viewIdentity($user, $contest, $request));

        // Re-opening the same contest on the same day is not a new view, so it
        // must not move the counter either.
        if (! $log->wasRecentlyCreated) {
            return;
        }

        $key = $this->counterKey($user, $request);

        // The memo was filled before this view was recorded, so it is now one
        // behind; linkViewStatus() is usually called right after this.
        unset($this->memo["views:{$key}"]);

        // Seed from the database if this is the first view of the day (the
        // count already includes the row just written), otherwise bump the
        // existing counter. Cache::add() is atomic, so concurrent requests
        // cannot each seed their own value.
        if (Cache::add($key, $this->countViewsInDatabase($user, $request), $this->counterTtl())) {
            return;
        }

        Cache::increment($key);
    }

    /**
     * Plan §1.3 (3) — this used to run a COUNT over link_view_logs on every
     * request. The counter now lives in the cache store (Redis in production)
     * and only falls back to the database once per user per day.
     */
    private function viewsToday(?User $user, Request $request): int
    {
        $key = $this->counterKey($user, $request);

        return $this->memo["views:{$key}"] ??= (int) Cache::remember(
            $key,
            $this->counterTtl(),
            fn () => $this->countViewsInDatabase($user, $request),
        );
    }

    private function countViewsInDatabase(?User $user, Request $request): int
    {
        return $this->scopeToToday(LinkViewLog::query(), $user, $request)->count();
    }

    private function alreadyViewedToday(?User $user, Contest $contest, Request $request): bool
    {
        return $this->memo["viewed:{$contest->id}"] ??= $this->scopeToToday(LinkViewLog::query(), $user, $request)
            ->where('contest_id', $contest->id)
            ->exists();
    }

    /**
     * The identity of "this user viewed this contest today" — the same shape
     * the unique-ish firstOrCreate lookup and the daily count both rely on.
     *
     * @return array<string, mixed>
     */
    private function viewIdentity(?User $user, Contest $contest, Request $request): array
    {
        return [
            'user_id' => $user?->id,
            'contest_id' => $contest->id,
            'ip_address' => $user ? null : $request->ip(),
            'viewed_on' => today(),
        ];
    }

    /**
     * Plan §1.3 (2): whereDate() wraps the column in DATE(), which makes the
     * (user_id, viewed_on) index unusable. A range over the day keeps the
     * index and, unlike a plain date-string equality, matches whether the
     * driver stored the value as a date or as a midnight timestamp.
     */
    private function scopeToToday($query, ?User $user, Request $request)
    {
        return $query
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->when(! $user, fn ($q) => $q->whereNull('user_id')->where('ip_address', $request->ip()))
            ->whereBetween('viewed_on', [today()->startOfDay(), today()->endOfDay()]);
    }

    private function counterKey(?User $user, Request $request): string
    {
        $scope = $user ? "user:{$user->id}" : 'ip:'.$request->ip();

        return "link-views:{$scope}:".today()->toDateString();
    }

    /**
     * Outlive the day it counts so a request near midnight cannot read a key
     * that expired mid-check; the date in the key makes the next day a miss.
     */
    private function counterTtl(): \DateTimeInterface
    {
        return today()->addDays(2);
    }

    private function hasUnlimitedSubscription(User $user): bool
    {
        return $this->memo["unlimited:{$user->id}"] ??= $user->subscriptions()
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->whereHas('package', fn ($query) => $query->where('has_unlimited_access', true))
            ->exists();
    }

    private function dailyLimitFor(?User $user): int
    {
        $memoKey = 'limit:'.($user?->id ?? 'guest');

        if (isset($this->memo[$memoKey])) {
            return $this->memo[$memoKey];
        }

        $packageLimit = $user?->subscriptions()
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->with('package')
            ->latest()
            ->first()
            ?->package
            ?->daily_link_view_limit;

        return $this->memo[$memoKey] = (int) ($packageLimit ?? $this->setting('daily_free_link_view_limit') ?? 2);
    }

    private function guestLinksEnabled(): bool
    {
        return filter_var($this->setting('guest_can_view_links') ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Site settings change rarely and are read on every unlock request, so they
     * come from the model's cached reader rather than a query each time
     * (plan §7.2).
     */
    private function setting(string $key): ?string
    {
        return $this->memo["setting:{$key}"] ??= SiteSetting::cachedValue($key);
    }
}
