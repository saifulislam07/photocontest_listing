@extends('adminlte::page')

@section('title', 'Categories')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Categories</h1>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">New category</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.categories.index') }}">
                <div class="col-md-6">
                    <x-adminlte-input name="q" label="Search" placeholder="Category name" value="{{ request('q') }}" />
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-categories" method="post" action="{{ route('admin.categories.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-categories">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="categories" aria-label="Select all categories">
                        </th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Contests</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $category->id }}" form="bulk-delete-categories" data-check-group="categories" aria-label="Select {{ $category->name }}">
                            </td>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                @if ($category->description)
                                    <div class="text-muted small text-truncate" style="max-width: 420px;">{{ $category->description }}</div>
                                @endif
                            </td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td>{{ $category->contests_count }}</td>
                            <td>
                                <span class="badge badge-{{ $category->is_active ? 'success' : 'secondary' }}">
                                    {{ $category->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Category actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-delete-form data-confirm-title="Delete this category? Its contests become Open call.">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="6">No categories yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">{{ $categories->total() }} categories</div>
                {{ $categories->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
