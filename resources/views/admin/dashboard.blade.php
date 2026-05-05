@extends('adminlte::page')

@section('title', 'Admin Dashboard')

@section('content_header')
    <h1>Admin Dashboard</h1>
@endsection

@section('content')
    <div class="row">
        @foreach ([
            'Total contests' => $totalContests,
            'Published contests' => $publishedContests,
            'Pending scraped contests' => $pendingContests,
            'Expired contests' => $expiredContests,
            'Total users' => $totalUsers,
            'Active subscribers' => $activeSubscribers,
            'Revenue' => number_format($revenue, 2),
            'Today scraped' => $todayScraped,
        ] as $label => $value)
            <div class="col-md-3 col-sm-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3>{{ $value }}</h3>
                        <p>{{ $label }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
