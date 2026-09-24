@extends('adminlte::page')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Subscription Packages</h1>
        <a class="btn btn-primary" href="{{ route('admin.subscription-packages.create') }}">New package</a>
    </div>
@endsection

@section('content')
    <div class="card"><div class="card-body table-responsive">
        <form id="bulk-delete-packages" method="post" action="{{ route('admin.subscription-packages.bulk-destroy') }}" data-bulk-delete-form>
            @csrf
            @method('delete')
        </form>
        <div class="admin-bulk-actions">
            <button class="btn btn-outline-danger" type="submit" form="bulk-delete-packages">Delete selected</button>
        </div>
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th class="admin-row-check">
                        <input type="checkbox" data-check-all="packages" aria-label="Select all packages">
                    </th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($packages as $package)
                    <tr>
                        <td>
                            <input type="checkbox" name="ids[]" value="{{ $package->id }}" form="bulk-delete-packages" data-check-group="packages" aria-label="Select {{ $package->name }}">
                        </td>
                        <td>{{ $package->name }}</td>
                        <td>{{ $package->currency }} {{ $package->price }}</td>
                        <td>
                            <span class="badge badge-{{ $package->is_active ? 'success' : 'secondary' }}">
                                {{ $package->is_active ? 'Active' : 'Paused' }}
                            </span>
                        </td>
                        <td class="text-right">
                            <div class="admin-table-actions" role="group" aria-label="Package actions">
                                <a class="btn btn-outline-primary" href="{{ route('admin.subscription-packages.edit', $package) }}">Edit</a>
                                <form method="post" action="{{ route('admin.subscription-packages.destroy', $package) }}" data-delete-form data-confirm-title="Delete this package?">
                                    @csrf
                                    @method('delete')
                                    <button class="btn btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-center text-muted py-4" colspan="5">No packages found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="admin-pagination-footer">
            {{ $packages->links('pagination::bootstrap-4') }}
        </div>
    </div></div>
@endsection
