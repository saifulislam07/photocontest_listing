@extends('adminlte::page')

@section('title', $post->exists ? 'Edit Post' : 'New Post')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $post->exists ? 'Edit Post' : 'New Post' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.blog-posts.index') }}">Back to posts</a>
    </div>
@endsection

@section('content')
    <form method="post" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.blog-posts.update', $post) : route('admin.blog-posts.store') }}">
        @csrf
        @if ($post->exists) @method('put') @endif
        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="title" label="Title" value="{{ old('title', $post->title) }}" required />
                <x-adminlte-input name="slug" label="Slug" value="{{ old('slug', $post->slug) }}" placeholder="Leave blank to generate from the title" />
                <x-adminlte-input name="excerpt" label="Excerpt" value="{{ old('excerpt', $post->excerpt) }}" maxlength="255" placeholder="One or two sentences shown in lists" />

                <div class="form-group">
                    <label for="featured_image">Featured image</label>
                    @if ($post->featured_image_path)
                        <div class="mb-2">
                            <img src="{{ asset('storage/'.$post->featured_image_path) }}" alt="Current featured image" class="img-thumbnail" style="max-height: 160px;">
                        </div>
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="remove_featured_image" name="remove_featured_image" value="1">
                            <label class="custom-control-label" for="remove_featured_image">Remove current image</label>
                        </div>
                    @endif
                    <input type="file" id="featured_image" name="featured_image" accept="image/jpeg,image/png,image/webp" class="form-control-file @error('featured_image') is-invalid @enderror">
                    <small class="form-text text-muted">JPG, PNG or WebP up to 5 MB. Portrait images suit the homepage journal strip.</small>
                    @error('featured_image')
                        <span class="invalid-feedback d-block">{{ $message }}</span>
                    @enderror
                </div>

                <x-adminlte-textarea name="content" label="Content (HTML allowed)" rows="14">{{ old('content', $post->content) }}</x-adminlte-textarea>
                <x-adminlte-input name="seo_title" label="SEO title" value="{{ old('seo_title', $post->seo_title) }}" />
                <x-adminlte-textarea name="seo_description" label="SEO description" rows="2">{{ old('seo_description', $post->seo_description) }}</x-adminlte-textarea>
                <x-adminlte-input name="published_at" type="date" label="Publish date" value="{{ old('published_at', $post->published_at?->format('Y-m-d')) }}" />
                <x-adminlte-input-switch value="1" name="is_published" label="Published" :checked="(bool) old('is_published', $post->is_published)" />
                <button class="btn btn-primary">Save post</button>
            </div>
        </div>
    </form>
@endsection
