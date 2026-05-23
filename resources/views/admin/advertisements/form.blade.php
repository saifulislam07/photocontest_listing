@extends('adminlte::page')

@section('title', $advertisement->exists ? 'Edit Sponsor' : 'New Sponsor')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $advertisement->exists ? 'Edit Sponsor' : 'New Sponsor' }}</h1>
    </div>
@endsection

@section('content')
    <form method="post" enctype="multipart/form-data" action="{{ $advertisement->exists ? route('admin.advertisements.update', $advertisement) : route('admin.advertisements.store') }}">
        @csrf
        @if ($advertisement->exists) @method('put') @endif

        <div class="card">
            <div class="card-body">
                <x-adminlte-input name="name" label="Sponsor name / ad title" value="{{ old('name', $advertisement->name) }}" required />

                <x-adminlte-select name="placement" label="Section placement" required>
                    @foreach ($placements as $key => $label)
                        <option value="{{ $key }}" @selected(old('placement', $advertisement->placement) === $key)>{{ $label }}</option>
                    @endforeach
                </x-adminlte-select>

                <x-adminlte-input name="target_url" label="Target URL" value="{{ old('target_url', $advertisement->target_url) }}" placeholder="https://example.com/sponsor-page" />

                <div class="form-group">
                    <label for="image">Sponsor image</label>
                    <input id="image" class="form-control-file" type="file" name="image" accept="image/*">
                    @if ($advertisement->image_path)
                        <p class="text-muted small mt-2 mb-0">Current image: {{ $advertisement->image_path }}</p>
                    @endif
                    @error('image')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <x-adminlte-input name="starts_at" type="date" label="Starts at" value="{{ old('starts_at', $advertisement->starts_at?->format('Y-m-d')) }}" />
                    </div>
                    <div class="col-md-6">
                        <x-adminlte-input name="ends_at" type="date" label="Ends at" value="{{ old('ends_at', $advertisement->ends_at?->format('Y-m-d')) }}" />
                    </div>
                </div>

                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" class="custom-control-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $advertisement->is_active ?? true))>
                        <label class="custom-control-label" for="is_active">Active</label>
                    </div>
                </div>

                <button class="btn btn-primary">Save sponsor</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.advertisements.index') }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection
