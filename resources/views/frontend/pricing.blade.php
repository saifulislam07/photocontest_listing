@extends('layouts.frontend')

@section('title', 'Pricing | '.config('app.name'))

@section('content')
    <section class="page-hero">
        <div class="container page-heading">
            <p class="eyebrow">Unlock more opportunities</p>
            <h1>Subscription packages</h1>
        </div>
    </section>
    <section class="section section-white">
        <div class="container grid pricing-grid">
            @foreach ($packages as $package)
                <article class="contest-card price-card {{ $package->is_featured ? 'featured' : '' }}">
                    @if ($package->is_featured)<span class="featured-badge">Popular</span>@endif
                    <h2>{{ $package->name }}</h2>
                    <p class="price">{{ $package->currency }} {{ $package->price }}</p>
                    <p>{{ $package->duration_days }} days / {{ $package->has_unlimited_access ? 'Unlimited links' : $package->daily_link_view_limit.' links/day' }}</p>
                    @auth
                        <form method="post" action="{{ route('subscriptions.subscribe', $package) }}">
                            @csrf
                            <button class="button" type="submit">Choose package</button>
                        </form>
                    @else
                        <a class="button" href="{{ route('login') }}">Login to subscribe</a>
                    @endauth
                </article>
            @endforeach
        </div>
    </section>
@endsection
