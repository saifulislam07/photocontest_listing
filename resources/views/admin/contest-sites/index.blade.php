@extends('adminlte::page')

@section('title', 'Contest Sites')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Contest Sites</h1>
        <a class="btn btn-primary" href="{{ route('admin.contest-sites.create') }}">New site</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.contest-sites.index') }}">
                <div class="col-md-5">
                    <x-adminlte-input name="q" label="Search" placeholder="Name, URL, category" value="{{ request('q') }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="status" label="Status">
                        <option value="">All status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="paused" @selected(request('status') === 'paused')>Paused</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.contest-sites.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-contest-sites" method="post" action="{{ route('admin.contest-sites.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-contest-sites">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="contest-sites" aria-label="Select all contest sites">
                        </th>
                        <th>Site</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Last reviewed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sites as $site)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $site->id }}" form="bulk-delete-contest-sites" data-check-group="contest-sites" aria-label="Select {{ $site->name }}">
                            </td>
                            <td>
                                <strong>{{ $site->name }}</strong>
                                <div class="text-truncate small" style="max-width: 420px;">
                                    <a href="{{ $site->url }}" target="_blank" rel="noopener noreferrer">{{ $site->url }}</a>
                                </div>
                            </td>
                            <td>{{ $site->category ?: 'General' }}</td>
                            <td>
                                <span class="badge badge-{{ $site->is_active ? 'success' : 'secondary' }}">
                                    {{ $site->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </td>
                            <td>{{ $site->last_reviewed_at?->format('Y-m-d') ?? 'Not reviewed' }}</td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Contest site actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.contest-sites.edit', $site) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.contest-sites.destroy', $site) }}" data-delete-form data-confirm-title="Delete this contest site?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="6">No contest sites saved.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">
                    Showing {{ $sites->firstItem() ?? 0 }}-{{ $sites->lastItem() ?? 0 }} of {{ $sites->total() }} contest sites
                </div>
                {{ $sites->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
