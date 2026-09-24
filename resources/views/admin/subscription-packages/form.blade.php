@extends('adminlte::page')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $package->exists ? 'Edit Package' : 'New Package' }}</h1>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $package->exists ? route('admin.subscription-packages.update', $package) : route('admin.subscription-packages.store') }}">
        @csrf
        @if ($package->exists) @method('put') @endif
        <div class="card"><div class="card-body">
            <x-adminlte-input name="name" label="Name" value="{{ old('name', $package->name) }}" required />
            <x-adminlte-input name="price" type="number" step="0.01" label="Price" value="{{ old('price', $package->price ?? 0) }}" />
            <x-adminlte-input name="currency" label="Currency" value="{{ old('currency', $package->currency ?? 'USD') }}" />
            <x-adminlte-input name="duration_days" type="number" label="Duration days" value="{{ old('duration_days', $package->duration_days ?? 30) }}" />
            <x-adminlte-input name="daily_link_view_limit" type="number" label="Daily link limit" value="{{ old('daily_link_view_limit', $package->daily_link_view_limit) }}" />
            <x-adminlte-input name="monthly_link_view_limit" type="number" label="Monthly link limit" value="{{ old('monthly_link_view_limit', $package->monthly_link_view_limit) }}" />
            <x-adminlte-input-switch value="1" name="has_unlimited_access" label="Unlimited access" :checked="old('has_unlimited_access', $package->has_unlimited_access)" />
            <x-adminlte-input-switch value="1" name="is_featured" label="Featured" :checked="old('is_featured', $package->is_featured)" />
            <x-adminlte-input-switch value="1" name="is_active" label="Active" :checked="old('is_active', $package->is_active ?? true)" />
            <button class="btn btn-primary">Save</button>
        </div></div>
    </form>
@endsection
