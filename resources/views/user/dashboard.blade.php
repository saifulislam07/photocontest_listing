@extends('layouts.frontend')

@section('title', 'User Dashboard | '.config('app.name'))

@section('content')
    <section class="page-hero dashboard-hero">
        <div class="container page-heading dashboard-heading">
            <div>
                <p class="eyebrow">Photographer workspace</p>
                <h1>Welcome back, {{ $user->name }}.</h1>
                <p class="page-intro">Track saved contests, unlocked submission links, subscription access, and upcoming deadlines from one focused dashboard.</p>
            </div>
            <div class="dashboard-actions">
                <a class="button" href="{{ route('contests.index') }}">Browse contests</a>
                <a class="ghost-button" href="{{ route('pricing') }}">Upgrade plan</a>
            </div>
        </div>
    </section>

    <section class="section section-white">
        <div class="container dashboard-grid">
            <article class="metric-card">
                <span>Saved contests</span>
                <strong>{{ $favoriteContests->count() }}</strong>
                <small>Favorites kept for later review</small>
            </article>
            <article class="metric-card">
                <span>Viewed contests</span>
                <strong>{{ $viewedContests->count() }}</strong>
                <small>Recently opened contest pages</small>
            </article>
            <article class="metric-card">
                <span>Submission links</span>
                <strong>{{ $linkStatus['unlimited'] ? 'Unlimited' : $linkStatus['remaining'] }}</strong>
                <small>{{ $linkStatus['unlimited'] ? 'Active unlimited access' : 'Remaining today' }}</small>
            </article>
            <article class="metric-card">
                <span>Subscription</span>
                <strong>{{ $activeSubscription ? 'Active' : 'Free' }}</strong>
                <small>{{ $activeSubscription?->package?->name ?? 'Daily free limit applies' }}</small>
            </article>
        </div>
    </section>

    <section class="section section-muted">
        <div class="container dashboard-split">
            <article class="dashboard-panel subscription-panel">
                <p class="eyebrow">Access status</p>
                <h2>{{ $activeSubscription ? $activeSubscription->package->name : 'Free user access' }}</h2>
                @if ($activeSubscription)
                    <p>Your subscription is active until {{ $activeSubscription->ends_at?->format('M d, Y') }}.</p>
                    <dl class="dashboard-facts">
                        <div><dt>Daily link limit</dt><dd>{{ $activeSubscription->package->has_unlimited_access ? 'Unlimited' : ($activeSubscription->package->daily_link_view_limit ?? 'Package default') }}</dd></div>
                        <div><dt>Monthly limit</dt><dd>{{ $activeSubscription->package->monthly_link_view_limit ?? 'Not set' }}</dd></div>
                    </dl>
                @else
                    <p>You can still browse contests and unlock a limited number of submission links per day.</p>
                    <div class="usage-meter">
                        <span style="width: {{ $linkStatus['daily_limit'] ? min(100, ($linkStatus['used_today'] / $linkStatus['daily_limit']) * 100) : 0 }}%"></span>
                    </div>
                    <p class="usage-copy">{{ $linkStatus['used_today'] }} used today / {{ $linkStatus['daily_limit'] }} daily free links.</p>
                @endif
            </article>

            <article class="dashboard-panel package-panel">
                <p class="eyebrow">Recommended plans</p>
                <h2>Unlock more submission links</h2>
                <div class="mini-package-list">
                    @foreach ($availablePackages as $package)
                        <div>
                            <strong>{{ $package->name }}</strong>
                            <span>{{ $package->currency }} {{ $package->price }} / {{ $package->duration_days }} days</span>
                        </div>
                    @endforeach
                </div>
                <a class="button small-button" href="{{ route('pricing') }}">View pricing</a>
            </article>
        </div>
    </section>

    <section class="section section-white">
        <div class="container dashboard-columns">
            <article class="dashboard-panel">
                <div class="panel-title">
                    <div>
                        <p class="eyebrow">Favorites</p>
                        <h2>Saved contests</h2>
                    </div>
                    <a class="text-link" href="{{ route('contests.index') }}">Find more</a>
                </div>
                <div class="dashboard-list">
                    @forelse ($favoriteContests as $contest)
                        <a href="{{ route('contests.show', $contest) }}">
                            <strong>{{ $contest->title }}</strong>
                            <span>{{ $contest->category?->name ?? 'Open call' }} / {{ $contest->deadline?->format('M d, Y') ?? 'Rolling' }}</span>
                        </a>
                    @empty
                        <p class="empty-state">No favorite contests yet. Browse contests and save the opportunities you want to track.</p>
                    @endforelse
                </div>
            </article>

            <article class="dashboard-panel">
                <div class="panel-title">
                    <div>
                        <p class="eyebrow">History</p>
                        <h2>Unlocked links</h2>
                    </div>
                </div>
                <div class="dashboard-list">
                    @forelse ($unlockedLinks as $log)
                        @if ($log->contest)
                            <a href="{{ route('contests.show', $log->contest) }}">
                                <strong>{{ $log->contest->title }}</strong>
                                <span>Viewed {{ $log->viewed_on?->format('M d, Y') }}</span>
                            </a>
                        @endif
                    @empty
                        <p class="empty-state">No submission links unlocked today. Your link activity will appear here.</p>
                    @endforelse
                </div>
            </article>
        </div>
    </section>

    <section class="section section-white dashboard-lower">
        <div class="container dashboard-columns">
            <article class="dashboard-panel">
                <p class="eyebrow">Deadline alerts</p>
                <h2>Closing soon</h2>
                <div class="dashboard-list">
                    @foreach ($deadlineSoon as $contest)
                        <a href="{{ route('contests.show', $contest) }}">
                            <strong>{{ $contest->title }}</strong>
                            <span>{{ $contest->country?->name ?? 'Global' }} / Deadline {{ $contest->deadline?->format('M d, Y') }}</span>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="dashboard-panel">
                <p class="eyebrow">Account</p>
                <h2>Subscription history</h2>
                <div class="history-table">
                    @forelse ($subscriptions as $subscription)
                        <div>
                            <strong>{{ $subscription->package?->name ?? 'Package removed' }}</strong>
                            <span>{{ ucfirst(str_replace('_', ' ', $subscription->status)) }}</span>
                            <small>{{ $subscription->starts_at?->format('M d, Y') ?? 'Pending' }} - {{ $subscription->ends_at?->format('M d, Y') ?? 'Not active' }}</small>
                        </div>
                    @empty
                        <p class="empty-state">No subscription history yet.</p>
                    @endforelse
                </div>
                <div class="dashboard-actions compact-actions">
                    <a class="ghost-button" href="{{ route('profile.edit') }}">Edit profile</a>
                    <a class="ghost-button" href="{{ route('pricing') }}">Manage plan</a>
                </div>
            </article>
        </div>
    </section>
@endsection
