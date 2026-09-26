@extends('adminlte::page')

@section('title', 'Contests')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Contests</h1>
        <a class="btn btn-primary" href="{{ route('admin.contests.create') }}">New contest</a>
    </div>
@endsection

@section('content')
    @foreach ($importRuns as $run)
        <div class="alert alert-{{ ['completed' => 'light', 'skipped' => 'light', 'running' => 'info'][$run->status] ?? 'warning' }} small py-2">
            <strong>{{ $sources[$run->source] ?? $run->source }}</strong> import {{ $run->status }}
            {{ ($run->finished_at ?? $run->started_at)?->diffForHumans() }}:
            {{ $run->published }} published, {{ $run->held }} held for review, {{ $run->duplicates }} already listed, {{ $run->skipped }} skipped.
            @if ($run->deferred)
                {{ $run->deferred }} left for the next run (request limit).
            @endif
            @if ($run->error)
                <span class="text-muted">{{ $run->error }}</span>
            @endif
        </div>
    @endforeach

    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.contests.index') }}">
                <div class="col-md-2">
                    <x-adminlte-input name="q" label="Search" placeholder="Title, organizer, category, country" value="{{ request('q') }}" />
                </div>
                <div class="col-md-2">
                    <x-adminlte-select name="status" label="Status">
                        <option value="">All status</option>
                        @foreach (['pending', 'published', 'archived', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2">
                    <x-adminlte-select name="source" label="Source">
                        <option value="">All sources</option>
                        <option value="manual" @selected(request('source') === 'manual')>Added by hand</option>
                        @foreach ($sources as $key => $name)
                            <option value="{{ $key }}" @selected(request('source') === $key)>{{ $name }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-2">
                    <x-adminlte-input name="deadline_from" type="date" label="Deadline from" value="{{ request('deadline_from') }}" />
                </div>
                <div class="col-md-2">
                    <x-adminlte-input name="deadline_to" type="date" label="Deadline to" value="{{ request('deadline_to') }}" />
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary btn-block" type="submit">Search</button>
                        <a class="btn btn-outline-secondary btn-block mt-2" href="{{ route('admin.contests.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-contests" method="post" action="{{ route('admin.contests.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-contests">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="contests" aria-label="Select all contests">
                        </th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Deadline</th>
                        <th class="text-right">Visits</th>
                        <th class="text-right">Link views</th>
                        <th class="text-right">Entry fee</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contests as $contest)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $contest->id }}" form="bulk-delete-contests" data-check-group="contests" aria-label="Select {{ $contest->title }}">
                            </td>
                            <td>
                                <strong>{{ $contest->title }}</strong>
                                @if ($contest->is_featured)
                                    <span class="badge badge-warning ml-1">Featured</span>
                                @endif
                                @if ($contest->is_slider)
                                    <span class="badge badge-primary ml-1"><i class="fas fa-images mr-1"></i>Slider</span>
                                @endif
                                @if ($contest->source)
                                    <a class="badge badge-info ml-1" href="{{ $contest->source_url }}" target="_blank" rel="noopener" title="Imported from {{ $sources[$contest->source] ?? $contest->source }}"><i class="fas fa-cloud-download-alt mr-1"></i>{{ $sources[$contest->source] ?? $contest->source }}</a>
                                @endif
                                <div class="text-muted small">{{ $contest->organizer ?: 'Organizer not specified' }} / {{ $contest->country?->name ?? 'Global' }}</div>
                                @if ($contest->import_notes)
                                    <div class="admin-row-note" title="{{ $contest->import_notes }}"><i class="fas fa-exclamation-triangle mr-1"></i>Check before publishing: {{ $contest->import_notes }}</div>
                                @endif
                            </td>
                            <td>{{ $contest->category?->name ?? 'Open call' }}</td>
                            <td><span class="badge badge-{{ $contest->status === 'published' ? 'success' : 'secondary' }}">{{ ucfirst($contest->status) }}</span></td>
                            <td class="text-nowrap">{{ $contest->deadline?->format('Y-m-d') ?? 'Rolling' }}</td>
                            <td class="text-right font-weight-bold">{{ number_format($contest->visits_count) }}</td>
                            <td class="text-right">{{ number_format($contest->link_views_count) }}</td>
                            <td class="text-right text-nowrap">{{ $contest->entry_fee > 0 ? $contest->currency.' '.$contest->entry_fee : 'Free' }}</td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Contest actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.contests.edit', $contest) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.contests.destroy', $contest) }}" data-delete-form data-confirm-title="Delete this contest?" data-confirm-text="This action cannot be undone.">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="9">No contests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">
                    Showing {{ $contests->firstItem() ?? 0 }}-{{ $contests->lastItem() ?? 0 }} of {{ $contests->total() }} contests
                </div>
                {{ $contests->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
