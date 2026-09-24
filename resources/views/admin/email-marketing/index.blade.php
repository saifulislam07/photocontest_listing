@extends('adminlte::page')

@section('title', 'Email Marketing')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <div>
            <h1>Email Marketing</h1>
            <p class="text-muted mb-0">Manage newsletter subscribers and prepare campaign drafts.</p>
        </div>
        <form method="post" action="{{ route('admin.email-marketing.import-members') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Import members</button>
        </form>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-6 col-lg-3">
            <div class="card admin-kpi-card">
                <div class="card-body">
                    <span class="admin-kpi-icon bg-primary"><i class="fas fa-envelope"></i></span>
                    <div>
                        <p class="admin-kpi-value">{{ number_format($activeSubscriberCount) }}</p>
                        <p class="admin-kpi-label">Active subscribers</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card admin-kpi-card">
                <div class="card-body">
                    <span class="admin-kpi-icon bg-info"><i class="fas fa-users"></i></span>
                    <div>
                        <p class="admin-kpi-value">{{ number_format($memberCount) }}</p>
                        <p class="admin-kpi-label">Registered members</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Add Subscriber</h3>
                </div>
                <div class="card-body">
                    <form method="post" action="{{ route('admin.email-marketing.subscribers.store') }}">
                        @csrf
                        <x-adminlte-input name="name" label="Name" value="{{ old('name') }}" />
                        <x-adminlte-input name="email" type="email" label="Email" value="{{ old('email') }}" required />
                        <button class="btn btn-primary" type="submit">Add subscriber</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">New Campaign Draft</h3>
                </div>
                <div class="card-body">
                    <form method="post" action="{{ route('admin.email-marketing.campaigns.store') }}">
                        @csrf
                        <x-adminlte-input name="name" label="Campaign name" value="{{ old('name') }}" required />
                        <x-adminlte-input name="subject" label="Email subject" value="{{ old('subject') }}" required />
                        <x-adminlte-select name="status" label="Status">
                            <option value="draft">Draft</option>
                            <option value="ready">Ready</option>
                        </x-adminlte-select>
                        <x-adminlte-textarea name="body" label="Message">{{ old('body') }}</x-adminlte-textarea>
                        <button class="btn btn-primary" type="submit">Save campaign</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Subscribers</h3>
                </div>
                <div class="card-body">
                    <form class="row" method="get" action="{{ route('admin.email-marketing.index') }}">
                        <div class="col-md-8">
                            <x-adminlte-input name="q" label="Search" placeholder="Name, email, source" value="{{ request('q') }}" />
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-group w-100 admin-filter-actions">
                                <button class="btn btn-primary" type="submit">Search</button>
                                <a class="btn btn-outline-secondary" href="{{ route('admin.email-marketing.index') }}">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="card-body table-responsive pt-0">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Subscriber</th>
                                <th>Source</th>
                                <th>Status</th>
                                <th>Subscribed</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($subscribers as $subscriber)
                                <tr>
                                    <td>
                                        <strong>{{ $subscriber->name ?: 'No name' }}</strong>
                                        <div class="text-muted small">{{ $subscriber->email }}</div>
                                    </td>
                                    <td>{{ $subscriber->source }}</td>
                                    <td>
                                        <span class="badge badge-{{ $subscriber->is_active ? 'success' : 'secondary' }}">
                                            {{ $subscriber->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $subscriber->subscribed_at?->format('Y-m-d') ?? $subscriber->created_at?->format('Y-m-d') }}</td>
                                    <td class="text-right">
                                        <form method="post" action="{{ route('admin.email-marketing.subscribers.destroy', $subscriber) }}" data-delete-form data-confirm-title="Remove this subscriber?">
                                            @csrf
                                            @method('delete')
                                            <button class="btn btn-outline-danger" type="submit">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="text-center text-muted py-4" colspan="5">No subscribers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <div class="admin-pagination-footer">
                        <div class="text-muted small">
                            Showing {{ $subscribers->firstItem() ?? 0 }}-{{ $subscribers->lastItem() ?? 0 }} of {{ $subscribers->total() }} subscribers
                        </div>
                        {{ $subscribers->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Campaign Drafts</h3>
                </div>
                <div class="card-body admin-dashboard-list">
                    @forelse ($campaigns as $campaign)
                        <div class="admin-dashboard-list-item">
                            <div>
                                <strong>{{ $campaign->name }}</strong>
                                <div class="small text-muted">{{ $campaign->subject }}</div>
                            </div>
                            <span class="badge badge-{{ $campaign->status === 'sent' ? 'success' : ($campaign->status === 'ready' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($campaign->status) }}
                            </span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">No campaign drafts yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
