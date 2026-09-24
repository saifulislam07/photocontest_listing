@extends('adminlte::page')

@section('title', 'Sponsors')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Sponsors</h1>
        <a class="btn btn-primary" href="{{ route('admin.advertisements.create') }}">New sponsor</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.advertisements.index') }}">
                <div class="col-md-5">
                    <x-adminlte-select name="placement" label="Placement">
                        <option value="">All placements</option>
                        @foreach ($placements as $key => $label)
                            <option value="{{ $key }}" @selected(request('placement') === $key)>{{ $label }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.advertisements.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-advertisements" method="post" action="{{ route('admin.advertisements.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-advertisements">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="advertisements" aria-label="Select all sponsor placements">
                        </th>
                        <th>Sponsor</th>
                        <th>Placement</th>
                        <th>Status</th>
                        <th>Schedule</th>
                        <th>Link</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($advertisements as $advertisement)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $advertisement->id }}" form="bulk-delete-advertisements" data-check-group="advertisements" aria-label="Select {{ $advertisement->name }}">
                            </td>
                            <td>
                                <strong>{{ $advertisement->name }}</strong>
                                @if ($advertisement->image_path)
                                    <div class="text-muted small">Image uploaded</div>
                                @endif
                            </td>
                            <td>{{ $placements[$advertisement->placement] ?? $advertisement->placement }}</td>
                            <td>
                                <span class="badge badge-{{ $advertisement->is_active ? 'success' : 'secondary' }}">
                                    {{ $advertisement->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </td>
                            <td>
                                <div class="small">Starts: {{ $advertisement->starts_at?->format('Y-m-d') ?? 'Anytime' }}</div>
                                <div class="small">Ends: {{ $advertisement->ends_at?->format('Y-m-d') ?? 'No end date' }}</div>
                            </td>
                            <td class="text-truncate" style="max-width: 260px;">
                                @if ($advertisement->target_url)
                                    <a href="{{ $advertisement->target_url }}" target="_blank" rel="noopener">{{ $advertisement->target_url }}</a>
                                @else
                                    <span class="text-muted">No link</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Sponsor actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.advertisements.edit', $advertisement) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.advertisements.destroy', $advertisement) }}" data-delete-form data-confirm-title="Delete this sponsor placement?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="7">No sponsor placements found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">
                    Showing {{ $advertisements->firstItem() ?? 0 }}-{{ $advertisements->lastItem() ?? 0 }} of {{ $advertisements->total() }} sponsor placements
                </div>
                {{ $advertisements->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
