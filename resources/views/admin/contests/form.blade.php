@extends('adminlte::page')

@section('title', $contest->exists ? 'Edit Contest' : 'New Contest')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <div>
            <h1>{{ $contest->exists ? 'Edit Contest' : 'New Contest' }}</h1>
            @if ($contest->exists)
                <p>{{ $contest->title }}</p>
            @endif
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.contests.index') }}">Back to contests</a>
    </div>
@endsection

@section('content')
    @if ($contest->import_notes)
        <div class="alert alert-warning">
            <strong>Check before publishing:</strong> {{ $contest->import_notes }}
        </div>
    @endif

    <form method="post" enctype="multipart/form-data" action="{{ $contest->exists ? route('admin.contests.update', $contest) : route('admin.contests.store') }}">
        @csrf
        @if ($contest->exists) @method('put') @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h2 class="admin-form-section">Basics</h2>
                        <x-adminlte-input name="title" label="Title" value="{{ old('title', $contest->title) }}" required />
                        <div class="row">
                            <x-adminlte-input name="organizer" label="Organizer" fgroup-class="col-md-4" value="{{ old('organizer', $contest->organizer) }}" />
                            <x-adminlte-select name="category_id" label="Category" fgroup-class="col-md-4">
                                <option value="">Open call</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $contest->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </x-adminlte-select>
                            <x-adminlte-select name="country_id" label="Country" fgroup-class="col-md-4">
                                <option value="">Global</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @selected(old('country_id', $contest->country_id) == $country->id)>{{ $country->name }}</option>
                                @endforeach
                            </x-adminlte-select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h2 class="admin-form-section">Deadline, fee and prize</h2>
                        <div class="row">
                            <x-adminlte-input name="deadline" type="date" label="Deadline" fgroup-class="col-md-4" value="{{ old('deadline', $contest->deadline?->format('Y-m-d')) }}" />
                            <x-adminlte-input name="entry_fee" type="number" step="0.01" label="Entry fee" fgroup-class="col-md-4" value="{{ old('entry_fee', $contest->entry_fee ?? 0) }}" />
                            <x-adminlte-input name="currency" label="Currency" fgroup-class="col-md-4" value="{{ old('currency', $contest->currency ?? 'USD') }}" />
                        </div>
                        <x-adminlte-input name="prize" label="Prize" value="{{ old('prize', $contest->prize) }}" />
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h2 class="admin-form-section">Links</h2>
                        <x-adminlte-input name="submission_url" label="Submission URL" value="{{ old('submission_url', $contest->submission_url) }}" />
                        <div class="row">
                            <x-adminlte-input name="official_url" label="Official URL" fgroup-class="col-md-6" value="{{ old('official_url', $contest->official_url) }}" />
                            <x-adminlte-input name="source_url" label="Source / backlink URL" fgroup-class="col-md-6" value="{{ old('source_url', $contest->source_url) }}" />
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h2 class="admin-form-section">Content</h2>
                        <x-adminlte-textarea name="description" label="Description" rows="10">{{ old('description', $contest->description) }}</x-adminlte-textarea>
                        <x-adminlte-textarea name="eligibility" label="Eligibility" rows="3">{{ old('eligibility', $contest->eligibility) }}</x-adminlte-textarea>
                        <x-adminlte-textarea name="rules" label="Rules / copyright terms" rows="3">{{ old('rules', $contest->rules) }}</x-adminlte-textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="admin-sticky">
                    <div class="card">
                        <div class="card-body">
                            <h2 class="admin-form-section">Publishing</h2>
                            <x-adminlte-select name="status" label="Status">
                                @foreach (['pending', 'published', 'archived', 'rejected'] as $status)
                                    <option value="{{ $status }}" @selected(old('status', $contest->status ?: 'pending') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </x-adminlte-select>
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $contest->is_featured))>
                                    <label class="custom-control-label" for="is_featured">Featured on the homepage</label>
                                </div>
                                <small class="form-text text-muted">Shown in the "Featured contests" row on the homepage.</small>
                            </div>
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="is_slider" name="is_slider" value="1" @checked(old('is_slider', $contest->is_slider))>
                                    <label class="custom-control-label" for="is_slider">Show in the homepage slider</label>
                                </div>
                                <small class="form-text text-muted">Rotates in the big hero at the top of the homepage. Give it a wide banner; closed contests drop out on their own.</small>
                            </div>
                            @if ($contest->source)
                                <p class="small text-muted mb-3">
                                    Imported from
                                    <a href="{{ $contest->source_url }}" target="_blank" rel="noopener">{{ config("contest_import.sources.{$contest->source}.name", $contest->source) }}</a>.
                                    Saving here means the daily import leaves it alone.
                                </p>
                            @endif
                            <button class="btn btn-primary btn-block">Save contest</button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h2 class="admin-form-section">Banner</h2>
                            <div class="form-group mb-0">
                                @if ($contest->banner_path)
                                    <img src="{{ asset('storage/'.$contest->banner_path) }}" alt="Current banner" class="d-block w-100 mb-2" style="border-radius: 8px; max-height: 200px; object-fit: cover;">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="remove_banner" name="remove_banner" value="1" @checked(old('remove_banner'))>
                                        <label class="custom-control-label" for="remove_banner">Remove current banner</label>
                                    </div>
                                @endif
                                <label for="banner">{{ $contest->banner_path ? 'Replace banner' : 'Banner image' }}</label>
                                <input type="file" id="banner" name="banner" accept="image/jpeg,image/png,image/webp" class="form-control-file @error('banner') is-invalid @enderror">
                                <small class="form-text text-muted">JPG, PNG or WebP, at least 600×300, up to 5 MB. A wide landscape image works best; it fills the homepage hero.</small>
                                @error('banner')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h2 class="admin-form-section">Search engines</h2>
                            <x-adminlte-input name="seo_title" label="SEO title / teaser" value="{{ old('seo_title', $contest->seo_title) }}" />
                            <x-adminlte-textarea name="seo_description" label="SEO description / short description" rows="3">{{ old('seo_description', $contest->seo_description) }}</x-adminlte-textarea>
                            <x-adminlte-textarea name="seo_keywords" label="SEO keywords" rows="2" fgroup-class="mb-0">{{ old('seo_keywords', $contest->seo_keywords) }}</x-adminlte-textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
