@extends('adminlte::page')

@section('title', 'Members')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Members</h1>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.members.index') }}">
                <div class="col-md-4">
                    <x-adminlte-input name="q" label="Search" placeholder="Name or email" value="{{ request('q') }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="role" label="Role">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="email_status" label="Email">
                        <option value="">All email status</option>
                        <option value="verified" @selected(request('email_status') === 'verified')>Verified</option>
                        <option value="unverified" @selected(request('email_status') === 'unverified')>Unverified</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.members.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-members" method="post" action="{{ route('admin.members.bulk-destroy') }}" data-bulk-delete-form
                data-confirm-title="Delete selected members?"
                data-confirm-text="Their subscriptions, payment history, saved contests and devices are deleted with them. This cannot be undone.">
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-members">Delete selected</button>
                <span class="text-muted small">Staff accounts and your own account cannot be selected.</span>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="members" aria-label="Select all members">
                        </th>
                        <th>Member</th>
                        <th>Roles</th>
                        <th>Subscription</th>
                        <th class="text-right">Favorites</th>
                        <th class="text-right">Link views</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        @php
                            $activeSubscription = $member->subscriptions
                                ->where('status', 'active')
                                ->where('ends_at', '>=', now())
                                ->sortByDesc('ends_at')
                                ->first();
                        @endphp
                        <tr>
                            <td>
                                @unless ($member->is(auth()->user()) || $member->roles->pluck('name')->intersect($staffRoles)->isNotEmpty())
                                    <input type="checkbox" name="ids[]" value="{{ $member->id }}" form="bulk-delete-members" data-check-group="members" aria-label="Select {{ $member->name }}">
                                @endunless
                            </td>
                            <td>
                                <strong>{{ $member->name }}</strong>
                                <div class="text-muted small">{{ $member->email }}</div>
                                <span class="badge badge-{{ $member->email_verified_at ? 'success' : 'secondary' }}">
                                    {{ $member->email_verified_at ? 'Verified' : 'Unverified' }}
                                </span>
                            </td>
                            <td>
                                @forelse ($member->roles as $role)
                                    <span class="badge badge-info">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted">No role</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($activeSubscription)
                                    <strong>{{ $activeSubscription->package?->name ?? 'Package removed' }}</strong>
                                    <div class="small text-muted">Until {{ $activeSubscription->ends_at?->format('Y-m-d') }}</div>
                                @else
                                    <span class="text-muted">No active plan</span>
                                @endif
                            </td>
                            <td class="text-right">{{ number_format($member->favorite_contests_count) }}</td>
                            <td class="text-right">{{ number_format($member->link_view_logs_count) }}</td>
                            <td>{{ $member->created_at?->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="7">No members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">
                    Showing {{ $members->firstItem() ?? 0 }}-{{ $members->lastItem() ?? 0 }} of {{ $members->total() }} members
                </div>
                {{ $members->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
