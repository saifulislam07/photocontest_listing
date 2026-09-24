@extends('adminlte::page')

@section('title', $category->exists ? 'Edit Category' : 'New Category')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $category->exists ? 'Edit Category' : 'New Category' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">Back to categories</a>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('put') @endif
        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="name" label="Name" value="{{ old('name', $category->name) }}" required />
                <x-adminlte-input name="slug" label="Slug" value="{{ old('slug', $category->slug) }}" placeholder="Leave blank to generate from the name" />
                <x-adminlte-textarea name="description" label="Description" rows="3">{{ old('description', $category->description) }}</x-adminlte-textarea>
                <x-adminlte-input-switch value="1" name="is_active" label="Active (shown on the site)" :checked="(bool) old('is_active', $category->is_active)" />
                <button class="btn btn-primary">Save category</button>
            </div>
        </div>
    </form>
@endsection
