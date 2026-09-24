@extends('adminlte::page')

@section('title', $site->exists ? 'Edit Contest Site' : 'New Contest Site')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $site->exists ? 'Edit Contest Site' : 'New Contest Site' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.contest-sites.index') }}">Back to sites</a>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $site->exists ? route('admin.contest-sites.update', $site) : route('admin.contest-sites.store') }}">
        @csrf
        @if ($site->exists) @method('put') @endif
        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="name" label="Site name" value="{{ old('name', $site->name) }}" required />
                <x-adminlte-input name="url" label="Website URL" value="{{ old('url', $site->url) }}" placeholder="https://example.com/contests" required />
                <x-adminlte-input name="category" label="Category" value="{{ old('category', $site->category) }}" placeholder="Awards, grants, open calls..." />
                <x-adminlte-input name="last_reviewed_at" type="date" label="Last reviewed" value="{{ old('last_reviewed_at', $site->last_reviewed_at?->format('Y-m-d')) }}" />
                <x-adminlte-textarea name="notes" label="Notes">{{ old('notes', $site->notes) }}</x-adminlte-textarea>
                <x-adminlte-input-switch value="1" name="is_active" label="Active" :checked="old('is_active', $site->is_active ?? true)" />
                <button class="btn btn-primary">Save site</button>
            </div>
        </div>
    </form>
@endsection
