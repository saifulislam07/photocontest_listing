@extends('adminlte::page')

@section('content_header')
    <h1>{{ $source->exists ? 'Edit Source' : 'New Source' }}</h1>
@endsection

@section('content')
    <form method="post" action="{{ $source->exists ? route('admin.scraping-sources.update', $source) : route('admin.scraping-sources.store') }}">
        @csrf
        @if ($source->exists) @method('put') @endif
        <div class="card"><div class="card-body">
            <x-adminlte-input name="name" label="Name" value="{{ old('name', $source->name) }}" required />
            <x-adminlte-input name="url" label="URL" value="{{ old('url', $source->url) }}" required />
            <x-adminlte-input name="parser" label="Parser" value="{{ old('parser', $source->parser ?? 'generic') }}" />
            <x-adminlte-input-switch name="is_active" label="Active" :checked="old('is_active', $source->is_active ?? true)" />
            <button class="btn btn-primary">Save</button>
        </div></div>
    </form>
@endsection
