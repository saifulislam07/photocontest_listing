@extends('adminlte::page')

@section('title', 'Blog Posts')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>Blog Posts</h1>
        <a class="btn btn-primary" href="{{ route('admin.blog-posts.create') }}">New post</a>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.blog-posts.index') }}">
                <div class="col-md-5">
                    <x-adminlte-input name="q" label="Search" placeholder="Post title" value="{{ request('q') }}" />
                </div>
                <div class="col-md-3">
                    <x-adminlte-select name="status" label="Status">
                        <option value="">All</option>
                        <option value="published" @selected(request('status') === 'published')>Published</option>
                        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    </x-adminlte-select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.blog-posts.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <form id="bulk-delete-blog-posts" method="post" action="{{ route('admin.blog-posts.bulk-destroy') }}" data-bulk-delete-form>
                @csrf
                @method('delete')
            </form>
            <div class="admin-bulk-actions">
                <button class="btn btn-outline-danger" type="submit" form="bulk-delete-blog-posts">Delete selected</button>
            </div>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th class="admin-row-check">
                            <input type="checkbox" data-check-all="blog-posts" aria-label="Select all posts">
                        </th>
                        <th style="width: 72px;"></th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Published</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $post->id }}" form="bulk-delete-blog-posts" data-check-group="blog-posts" aria-label="Select {{ $post->title }}">
                            </td>
                            <td>
                                @if ($post->featured_image_path)
                                    <img src="{{ asset('storage/'.$post->featured_image_path) }}" alt="" class="rounded" style="width: 56px; height: 56px; object-fit: cover;">
                                @endif
                            </td>
                            <td>
                                <strong>{{ $post->title }}</strong>
                                <div class="text-muted small"><code>/blog/{{ $post->slug }}</code></div>
                            </td>
                            <td>
                                <span class="badge badge-{{ $post->is_published ? 'success' : 'secondary' }}">
                                    {{ $post->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td>{{ $post->published_at?->format('Y-m-d') ?? '—' }}</td>
                            <td class="text-right">
                                <div class="admin-table-actions" role="group" aria-label="Post actions">
                                    <a class="btn btn-outline-primary" href="{{ route('admin.blog-posts.edit', $post) }}">Edit</a>
                                    <form method="post" action="{{ route('admin.blog-posts.destroy', $post) }}" data-delete-form data-confirm-title="Delete this post?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-outline-danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="6">No posts yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">{{ $posts->total() }} posts</div>
                {{ $posts->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
