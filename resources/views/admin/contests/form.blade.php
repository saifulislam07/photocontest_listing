@extends('adminlte::page')

@section('title', $contest->exists ? 'Edit Contest' : 'New Contest')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>{{ $contest->exists ? 'Edit Contest' : 'New Contest' }}</h1>
    </div>
@endsection

@section('content')
    <form method="post" enctype="multipart/form-data" action="{{ $contest->exists ? route('admin.contests.update', $contest) : route('admin.contests.store') }}">
        @csrf
        @if ($contest->exists) @method('put') @endif
        <div class="card"><div class="card-body">
            <x-adminlte-input name="title" label="Title" value="{{ old('title', $contest->title) }}" required />
            <x-adminlte-input name="organizer" label="Organizer" value="{{ old('organizer', $contest->organizer) }}" />
            <x-adminlte-select name="category_id" label="Category">
                <option value="">Open call</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $contest->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-adminlte-select>
            <x-adminlte-select name="country_id" label="Country">
                <option value="">Global</option>
                @foreach ($countries as $country)
                    <option value="{{ $country->id }}" @selected(old('country_id', $contest->country_id) == $country->id)>{{ $country->name }}</option>
                @endforeach
            </x-adminlte-select>
            <x-adminlte-input name="deadline" type="date" label="Deadline" value="{{ old('deadline', $contest->deadline?->format('Y-m-d')) }}" />
            <x-adminlte-input name="entry_fee" type="number" step="0.01" label="Entry fee" value="{{ old('entry_fee', $contest->entry_fee ?? 0) }}" />
            <x-adminlte-input name="currency" label="Currency" value="{{ old('currency', $contest->currency ?? 'USD') }}" />
            <x-adminlte-input name="prize" label="Prize" value="{{ old('prize', $contest->prize) }}" />
            <x-adminlte-input name="submission_url" label="Submission URL" value="{{ old('submission_url', $contest->submission_url) }}" />
            <x-adminlte-input name="official_url" label="Official URL" value="{{ old('official_url', $contest->official_url) }}" />
            <x-adminlte-input name="source_url" label="Source / backlink URL" value="{{ old('source_url', $contest->source_url) }}" />
            <div class="form-group">
                <label for="banner">Banner image</label>
                @if ($contest->banner_path)
                    <div class="mb-2">
                        <img src="{{ asset('storage/'.$contest->banner_path) }}" alt="Current banner" class="img-thumbnail" style="max-height: 160px;">
                    </div>
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input" id="remove_banner" name="remove_banner" value="1" @checked(old('remove_banner'))>
                        <label class="custom-control-label" for="remove_banner">Remove current banner</label>
                    </div>
                @endif
                <input type="file" id="banner" name="banner" accept="image/jpeg,image/png,image/webp" class="form-control-file @error('banner') is-invalid @enderror">
                <small class="form-text text-muted">JPG, PNG or WebP, at least 600×300, up to 5 MB. A wide landscape image works best; it fills the homepage hero.</small>
                @error('banner')
                    <span class="invalid-feedback d-block">{{ $message }}</span>
                @enderror
            </div>
            <x-adminlte-textarea name="description" label="Description">{{ old('description', $contest->description) }}</x-adminlte-textarea>
            <x-adminlte-textarea name="eligibility" label="Eligibility">{{ old('eligibility', $contest->eligibility) }}</x-adminlte-textarea>
            <x-adminlte-textarea name="rules" label="Rules / copyright terms">{{ old('rules', $contest->rules) }}</x-adminlte-textarea>
            <x-adminlte-input name="seo_title" label="SEO title / teaser" value="{{ old('seo_title', $contest->seo_title) }}" />
            <x-adminlte-textarea name="seo_description" label="SEO description / short description">{{ old('seo_description', $contest->seo_description) }}</x-adminlte-textarea>
            <x-adminlte-textarea name="seo_keywords" label="SEO keywords">{{ old('seo_keywords', $contest->seo_keywords) }}</x-adminlte-textarea>
            <div class="form-group">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $contest->is_featured))>
                    <label class="custom-control-label" for="is_featured">Featured on the homepage</label>
                </div>
                <small class="form-text text-muted">Featured contests lead the homepage; the first one with a banner becomes the big hero.</small>
            </div>
            <x-adminlte-select name="status" label="Status">
                @foreach (['pending', 'published', 'archived', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $contest->status ?: 'pending') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </x-adminlte-select>
            <button class="btn btn-primary">Save</button>
        </div></div>
    </form>
@endsection
