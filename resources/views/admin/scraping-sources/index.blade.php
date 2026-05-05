@extends('adminlte::page')

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Scraping Sources</h1>
        <a class="btn btn-primary" href="{{ route('admin.scraping-sources.create') }}">New source</a>
    </div>
@endsection

@section('content')
    <div class="card"><div class="card-body table-responsive">
        <table class="table">
            @foreach ($sources as $source)
                <tr><td>{{ $source->name }}</td><td>{{ $source->url }}</td><td><a href="{{ route('admin.scraping-sources.edit', $source) }}">Edit</a></td></tr>
            @endforeach
        </table>
        {{ $sources->links() }}
    </div></div>
@endsection
