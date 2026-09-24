@extends('adminlte::page')

@section('title', 'Admin Dashboard')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="text-muted mb-0">Overview of contests, subscriptions, revenue, and saved contest sites.</p>
        </div>
        <div class="admin-table-actions">
            <a class="btn btn-primary" href="{{ route('admin.contests.create') }}">New contest</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.contest-sites.create') }}">Save site link</a>
        </div>
    </div>
@endsection

@section('content')
    <div class="row">
        @foreach ([
            ['label' => 'Total contests', 'value' => number_format($totalContests), 'icon' => 'fa-camera', 'color' => 'bg-primary'],
            ['label' => 'Published contests', 'value' => number_format($publishedContests), 'icon' => 'fa-check-circle', 'color' => 'bg-success'],
            ['label' => 'Pending review', 'value' => number_format($pendingContests), 'icon' => 'fa-clock', 'color' => 'bg-warning'],
            ['label' => 'Expired contests', 'value' => number_format($expiredContests), 'icon' => 'fa-calendar-times', 'color' => 'bg-danger'],
            ['label' => 'Total users', 'value' => number_format($totalUsers), 'icon' => 'fa-users', 'color' => 'bg-info'],
            ['label' => 'Active subscribers', 'value' => number_format($activeSubscribers), 'icon' => 'fa-user-check', 'color' => 'bg-success'],
            ['label' => 'Revenue', 'value' => number_format($revenue, 2), 'icon' => 'fa-dollar-sign', 'color' => 'bg-primary'],
            ['label' => 'Saved contest sites', 'value' => number_format($contestSites), 'icon' => 'fa-link', 'color' => 'bg-secondary'],
        ] as $metric)
            <div class="col-xl-3 col-md-4 col-sm-6">
                <div class="card admin-kpi-card">
                    <div class="card-body">
                        <span class="admin-kpi-icon {{ $metric['color'] }}">
                            <i class="fas {{ $metric['icon'] }}"></i>
                        </span>
                        <div>
                            <p class="admin-kpi-value">{{ $metric['value'] }}</p>
                            <p class="admin-kpi-label">{{ $metric['label'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Operations Health</h3>
                </div>
                <div class="card-body">
                    <div class="admin-progress-label">
                        <span>Published rate</span>
                        <strong>{{ $publishRate }}%</strong>
                    </div>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-success" style="width: {{ $publishRate }}%"></div>
                    </div>

                    <div class="admin-progress-label">
                        <span>Review queue</span>
                        <strong>{{ $reviewQueueRate }}%</strong>
                    </div>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-warning" style="width: {{ $reviewQueueRate }}%"></div>
                    </div>

                    <div class="admin-dashboard-list mt-4">
                        <div class="admin-dashboard-list-item">
                            <span>Active packages</span>
                            <strong>{{ number_format($activePackages) }}</strong>
                        </div>
                        <div class="admin-dashboard-list-item">
                            <span>Pending payments</span>
                            <strong>{{ number_format($pendingPayments) }}</strong>
                        </div>
                        <div class="admin-dashboard-list-item">
                            <span>Active saved sites</span>
                            <strong>{{ number_format($activeContestSites) }}</strong>
                        </div>
                        <div class="admin-dashboard-list-item">
                            <span>Revenue this month</span>
                            <strong>{{ number_format($monthlyRevenue, 2) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">Recent Contests</h3>
                    <a class="btn btn-sm btn-outline-primary ml-auto" href="{{ route('admin.contests.index') }}">View all</a>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Contest</th>
                                <th>Status</th>
                                <th>Deadline</th>
                                <th>Category</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentContests as $contest)
                                <tr>
                                    <td>
                                        <strong>{{ $contest->title }}</strong>
                                        <div class="text-muted small">{{ $contest->country?->name ?? 'Global' }}</div>
                                    </td>
                                    <td><span class="badge badge-{{ $contest->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($contest->status) }}</span></td>
                                    <td class="text-nowrap">{{ $contest->deadline?->format('Y-m-d') ?? 'Rolling' }}</td>
                                    <td>{{ $contest->category?->name ?? 'Open call' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No contests yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">Saved Contest Sites</h3>
                    <a class="btn btn-sm btn-outline-primary ml-auto" href="{{ route('admin.contest-sites.index') }}">Manage</a>
                </div>
                <div class="card-body admin-dashboard-list">
                    @forelse ($recentSites as $site)
                        <div class="admin-dashboard-list-item">
                            <div class="text-truncate">
                                <strong>{{ $site->name }}</strong>
                                <div class="small text-muted text-truncate" style="max-width: 260px;">{{ $site->url }}</div>
                            </div>
                            <span class="badge badge-{{ $site->is_active ? 'success' : 'secondary' }}">{{ $site->is_active ? 'Active' : 'Paused' }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No contest sites saved.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Subscription Packages</h3>
                </div>
                <div class="card-body admin-dashboard-list">
                    @forelse ($packages as $package)
                        <div class="admin-dashboard-list-item">
                            <div>
                                <strong>{{ $package->name }}</strong>
                                <div class="small text-muted">{{ $package->duration_days }} days</div>
                            </div>
                            <div class="text-right">
                                <strong>{{ $package->currency }} {{ $package->price }}</strong>
                                <div><span class="badge badge-{{ $package->is_active ? 'success' : 'secondary' }}">{{ $package->is_active ? 'Active' : 'Paused' }}</span></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No packages configured.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Payments</h3>
                </div>
                <div class="card-body admin-dashboard-list">
                    @forelse ($recentPayments as $payment)
                        <div class="admin-dashboard-list-item">
                            <div>
                                <strong>{{ $payment->currency }} {{ $payment->amount }}</strong>
                                <div class="small text-muted">{{ $payment->gateway }} / {{ $payment->created_at?->format('Y-m-d') }}</div>
                            </div>
                            <span class="badge badge-{{ $payment->status === 'approved' ? 'success' : ($payment->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst(str_replace('_', ' ', $payment->status)) }}</span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No payments yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
