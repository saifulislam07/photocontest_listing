@extends('adminlte::page')

@section('title', 'Countries')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Countries</h1>
        <a class="btn btn-primary" href="{{ route('admin.countries.create') }}">New country</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.countries.index') }}">
                <div class="col-md-6">
                    <x-adminlte-input name="q" label="Search" placeholder="Country name" value="{{ request('q') }}" />
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.countries.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-countries" method="post" action="{{ route('admin.countries.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-countries">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="countries" aria-label="Select all countries">
                        </th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Contests</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($countries as $country)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $country->id }}" form="bulk-delete-countries" data-check-group="countries" aria-label="Select {{ $country->name }}">
                            </td>
                            <td>
                                <strong>{{ $country->name }}</strong>
                                @if ($country->iso_code)
                                    <span class="text-muted small ml-1">{{ $country->iso_code }}</span>
                                @endif
                            </td>
                            <td><code>{{ $country->slug }}</code></td>
                            <td>{{ $country->contests_count }}</td>
                            <td>
                                <span class="badge badge-{{ $country->is_active ? 'success' : 'secondary' }}">
                                    {{ $country->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Country actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.countries.edit', $country) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.countries.destroy', $country) }}" data-delete-form data-confirm-title="Delete this country? Its contests become Global.">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="6">No countries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">{{ $countries->total() }} countries</div>
                {{ $countries->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
