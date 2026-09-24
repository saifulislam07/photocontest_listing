@extends('adminlte::page')

@section('title', $country->exists ? 'Edit Country' : 'New Country')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $country->exists ? 'Edit Country' : 'New Country' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.countries.index') }}">Back to countries</a>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $country->exists ? route('admin.countries.update', $country) : route('admin.countries.store') }}">
        @csrf
        @if ($country->exists) @method('put') @endif
        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="name" label="Name" value="{{ old('name', $country->name) }}" required />
                <x-adminlte-input name="slug" label="Slug" value="{{ old('slug', $country->slug) }}" placeholder="Leave blank to generate from the name" />
                <x-adminlte-input name="iso_code" label="ISO code" value="{{ old('iso_code', $country->iso_code) }}" placeholder="GB, BD, USA" maxlength="3" />
                <x-adminlte-input-switch value="1" name="is_active" label="Active (shown on the site)" :checked="(bool) old('is_active', $country->is_active)" />
                <button class="btn btn-primary">Save country</button>
            </div>
        </div>
    </form>
@endsection
