@extends('adminlte::page')

@section('title', $menu->exists ? 'Edit Menu' : 'New Menu')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@include('admin.partials.delete-confirmation')

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $menu->exists ? 'Edit Menu: '.$menu->name : 'New Menu' }}</h1>
        <a class="btn btn-outline-secondary" href="{{ route('admin.menus.index') }}">Back to menus</a>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}">
        @csrf
        @if ($menu->exists) @method('put') @endif
        <div class="card">
            <div class="card-header"><h3 class="card-title">Menu</h3></div>
            <div class="card-body">
                <x-adminlte-input name="name" label="Name" value="{{ old('name', $menu->name) }}" placeholder="Main navigation" required />
                <x-adminlte-input name="location" label="Location" value="{{ old('location', $menu->location) }}" list="menu-locations" placeholder="header" required />
                <datalist id="menu-locations">
                    @foreach ($locations as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </datalist>
                <x-adminlte-input-switch value="1" name="is_active" label="Active" :checked="(bool) old('is_active', $menu->is_active)" />
                <button class="btn btn-primary">{{ $menu->exists ? 'Save menu' : 'Create menu' }}</button>
            </div>
        </div>
    </form>

    @if ($menu->exists)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Links</h3></div>
            <div class="card-body table-responsive">
                <p class="text-muted small mb-3">Links show in order of the number, lowest first. Use a site path such as <code>/contests</code> or a full URL.</p>
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th style="width: 90px;">Order</th>
                            <th>Label</th>
                            <th>URL</th>
                            <th style="width: 110px;">New tab</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($menu->items as $item)
                            <tr>
                                <td>
                                    <input form="item-{{ $item->id }}" type="number" name="sort_order" value="{{ $item->sort_order }}" min="0" class="form-control form-control-sm" aria-label="Order for {{ $item->label }}">
                                </td>
                                <td>
                                    <input form="item-{{ $item->id }}" type="text" name="label" value="{{ $item->label }}" required maxlength="100" class="form-control form-control-sm" aria-label="Label">
                                </td>
                                <td>
                                    <input form="item-{{ $item->id }}" type="text" name="url" value="{{ $item->url }}" required class="form-control form-control-sm" aria-label="URL for {{ $item->label }}">
                                </td>
                                <td class="text-center">
                                    <input form="item-{{ $item->id }}" type="checkbox" name="opens_new_tab" value="1" @checked($item->opens_new_tab) aria-label="Open {{ $item->label }} in a new tab">
                                </td>
                                <td class="text-right text-nowrap">
                                    <form id="item-{{ $item->id }}" method="post" action="{{ route('admin.menus.items.update', [$menu, $item]) }}" class="d-inline">
                                        @csrf
                                        @method('put')
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                    </form>
                                    <form method="post" action="{{ route('admin.menus.items.destroy', [$menu, $item]) }}" class="d-inline" data-delete-form data-confirm-title="Remove this link?">
                                        @csrf
                                        @method('delete')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        <tr class="table-light">
                            <td>
                                <input form="new-item" type="number" name="sort_order" min="0" placeholder="auto" class="form-control form-control-sm" aria-label="Order for the new link">
                            </td>
                            <td>
                                <input form="new-item" type="text" name="label" value="{{ old('label') }}" required maxlength="100" placeholder="Contests" class="form-control form-control-sm @error('label') is-invalid @enderror" aria-label="New link label">
                            </td>
                            <td>
                                <input form="new-item" type="text" name="url" value="{{ old('url') }}" required placeholder="/contests" class="form-control form-control-sm @error('url') is-invalid @enderror" aria-label="New link URL">
                            </td>
                            <td class="text-center">
                                <input form="new-item" type="checkbox" name="opens_new_tab" value="1" aria-label="Open the new link in a new tab">
                            </td>
                            <td class="text-right">
                                <form id="new-item" method="post" action="{{ route('admin.menus.items.store', $menu) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit">Add link</button>
                                </form>
                            </td>
                        </tr>
                    </tbody>
                </table>
                @if ($errors->has('label') || $errors->has('url'))
                    <div class="text-danger small">{{ $errors->first('label') ?: $errors->first('url') }}</div>
                @endif
            </div>
        </div>
    @endif
@endsection
