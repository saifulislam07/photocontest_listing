@extends('adminlte::page')

@section('title', 'Pages')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Pages</h1>
        <a class="btn btn-primary" href="{{ route('admin.pages.create') }}">New page</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-responsive">
            <p class="text-muted">
                Pages are served at <code>/pages/&lt;slug&gt;</code>. The site footer links to
                <code>about-us</code>, <code>terms-and-conditions</code> and <code>privacy-policy</code>, so keep those slugs.
            </p>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pages as $page)
                        <tr>
                            <td><strong>{{ $page->title }}</strong></td>
                            <td><code>/pages/{{ $page->slug }}</code></td>
                            <td>
                                <span class="badge badge-{{ $page->is_published ? 'success' : 'secondary' }}">
                                    {{ $page->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ $page->updated_at?->format('Y-m-d') }}</td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Page actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.pages.edit', $page) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.pages.destroy', $page) }}" data-delete-form data-confirm-title="Delete this page?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="5">No pages yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
