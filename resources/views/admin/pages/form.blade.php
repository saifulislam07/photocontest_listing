@extends('adminlte::page')

@section('title', $page->exists ? 'Edit Page' : 'New Page')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $page->exists ? 'Edit Page' : 'New Page' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.pages.index') }}">Back to pages</a>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
        @csrf
        @if ($page->exists) @method('put') @endif
        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="title" label="Title" value="{{ old('title', $page->title) }}" required />
                <x-adminlte-input name="slug" label="Slug" value="{{ old('slug', $page->slug) }}" placeholder="Leave blank to generate from the title" />
                <x-adminlte-textarea name="content" label="Content (HTML allowed)" rows="16">{{ old('content', $page->content) }}</x-adminlte-textarea>
                <x-adminlte-input name="seo_title" label="SEO title" value="{{ old('seo_title', $page->seo_title) }}" />
                <x-adminlte-textarea name="seo_description" label="SEO description" rows="2">{{ old('seo_description', $page->seo_description) }}</x-adminlte-textarea>
                <x-adminlte-input-switch value="1" name="is_published" label="Published" :checked="(bool) old('is_published', $page->is_published)" />
                <button class="btn btn-primary">Save page</button>
            </div>
        </div>
    </form>
@endsection
