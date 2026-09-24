@extends('adminlte::page')

@section('title', 'Menus')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Menus</h1>
        <a class="btn btn-primary" href="{{ route('admin.menus.create') }}">New menu</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-responsive">
            <p class="text-muted">
                The website reads the <code>header</code> menu for its top navigation and the <code>footer</code> menu for the
                footer's “Site” column. When a menu is missing or inactive, the site shows its built-in links instead.
            </p>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Links</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($menus as $menu)
                        <tr>
                            <td><strong>{{ $menu->name }}</strong></td>
                            <td>
                                <code>{{ $menu->location }}</code>
                                <span class="text-muted small ml-1">{{ $locations[$menu->location] ?? 'Not used by the site' }}</span>
                            </td>
                            <td>{{ $menu->items_count }}</td>
                            <td>
                                <span class="badge badge-{{ $menu->is_active ? 'success' : 'secondary' }}">
                                    {{ $menu->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Menu actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.menus.edit', $menu) }}">Edit links</a>
                                    <form method="post" action="{{ route('admin.menus.destroy', $menu) }}" data-delete-form data-confirm-title="Delete this menu and all its links?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="5">No menus yet. Create one with location “header” or “footer”.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
