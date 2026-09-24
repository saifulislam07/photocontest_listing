@extends('adminlte::page')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>Settings</h1>
    </div>
@endsection

@section('content')
    <form method="post" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('put')
        <div class="card"><div class="card-body">
            <x-adminlte-input name="daily_free_link_view_limit" type="number" label="Daily free link view limit" value="{{ old('daily_free_link_view_limit', $settings['daily_free_link_view_limit'] ?? 2) }}" />
            <x-adminlte-input-switch value="1" name="guest_can_view_links" label="Guest users can view links" :checked="old('guest_can_view_links', $settings['guest_can_view_links'] ?? false)" />
            <x-adminlte-input name="google_analytics_id" label="Google Analytics ID" value="{{ old('google_analytics_id', $tracking->google_analytics_id) }}" />
            <x-adminlte-textarea name="google_tag_manager_code" label="Google Tag Manager">{{ old('google_tag_manager_code', $tracking->google_tag_manager_code) }}</x-adminlte-textarea>
            <x-adminlte-input name="google_search_console_token" label="Search Console token" value="{{ old('google_search_console_token', $tracking->google_search_console_token) }}" />
            <x-adminlte-input name="facebook_pixel_id" label="Facebook Pixel ID" value="{{ old('facebook_pixel_id', $tracking->facebook_pixel_id) }}" />
            <x-adminlte-textarea name="facebook_messenger_code" label="Messenger code">{{ old('facebook_messenger_code', $tracking->facebook_messenger_code) }}</x-adminlte-textarea>
            <button class="btn btn-primary">Save settings</button>
        </div></div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Website text</h3>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Text shown on the public website. Each box shows its default in grey; leave a box empty to keep
                    the default. Changes appear on the site within a few minutes.
                </p>
                @foreach ($contentFields as $group => $fields)
                    <h5 class="mt-4 mb-3 border-bottom pb-2">{{ $group }}</h5>
                    <div class="row">
                        @foreach ($fields as $field => $definition)
                            @php
                                [$label, $default] = $definition;
                                $rows = $definition[2] ?? 1;
                                $value = old('content.'.$field, $content[$field] ?? '');
                            @endphp
                            <div class="{{ $rows > 1 ? 'col-12' : 'col-md-6' }} form-group">
                                <label for="content-{{ $field }}">{{ $label }}</label>
                                @if ($rows > 1)
                                    <textarea id="content-{{ $field }}" name="content[{{ $field }}]" rows="{{ $rows }}" class="form-control @error('content.'.$field) is-invalid @enderror" placeholder="{{ $default }}">{{ $value }}</textarea>
                                @else
                                    <input id="content-{{ $field }}" type="text" name="content[{{ $field }}]" value="{{ $value }}" class="form-control @error('content.'.$field) is-invalid @enderror" placeholder="{{ $default }}">
                                @endif
                                @error('content.'.$field)
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <button class="btn btn-primary">Save settings</button>
            </div>
        </div>
    </form>
@endsection
