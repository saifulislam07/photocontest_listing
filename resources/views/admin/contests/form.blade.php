@extends('adminlte::page')

@section('title', $contest->exists ? 'Edit Contest' : 'New Contest')

@section('content_header')
    <h1>{{ $contest->exists ? 'Edit Contest' : 'New Contest' }}</h1>
@endsection

@section('content')
    <form method="post" action="{{ $contest->exists ? route('admin.contests.update', $contest) : route('admin.contests.store') }}">
        @csrf
        @if ($contest->exists) @method('put') @endif
        <div class="card"><div class="card-body">
            <x-adminlte-input name="title" label="Title" value="{{ old('title', $contest->title) }}" required />
            <x-adminlte-input name="organizer" label="Organizer" value="{{ old('organizer', $contest->organizer) }}" />
            <x-adminlte-input name="deadline" type="date" label="Deadline" value="{{ old('deadline', $contest->deadline?->format('Y-m-d')) }}" />
            <x-adminlte-input name="entry_fee" type="number" step="0.01" label="Entry fee" value="{{ old('entry_fee', $contest->entry_fee ?? 0) }}" />
            <x-adminlte-input name="currency" label="Currency" value="{{ old('currency', $contest->currency ?? 'USD') }}" />
            <x-adminlte-input name="submission_url" label="Submission URL" value="{{ old('submission_url', $contest->submission_url) }}" />
            <x-adminlte-input name="official_url" label="Official URL" value="{{ old('official_url', $contest->official_url) }}" />
            <x-adminlte-textarea name="description" label="Description">{{ old('description', $contest->description) }}</x-adminlte-textarea>
            <x-adminlte-select name="status" label="Status">
                @foreach (['pending', 'published', 'archived', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $contest->status ?: 'pending') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </x-adminlte-select>
            <button class="btn btn-primary">Save</button>
        </div></div>
    </form>
@endsection
