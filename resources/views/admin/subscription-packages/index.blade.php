@extends('adminlte::page')

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Subscription Packages</h1>
        <a class="btn btn-primary" href="{{ route('admin.subscription-packages.create') }}">New package</a>
    </div>
@endsection

@section('content')
    <div class="card"><div class="card-body table-responsive">
        <table class="table">
            @foreach ($packages as $package)
                <tr><td>{{ $package->name }}</td><td>{{ $package->currency }} {{ $package->price }}</td><td><a href="{{ route('admin.subscription-packages.edit', $package) }}">Edit</a></td></tr>
            @endforeach
        </table>
        {{ $packages->links() }}
    </div></div>
@endsection
