@extends('layouts.frontend')

@section('title', 'Photography contests, grants, awards, and open calls')

@section('content')
    <section class="hero directory-hero">
        <div class="container hero-inner">
            <div class="hero-copy">
                <p class="eyebrow">Global photography contest directory</p>
                <h1>Find the right photography contest before the deadline passes.</h1>
                <p>Browse recommended awards, new open calls, grants, exhibitions, free contests, and deadline-soon opportunities in one fast directory.</p>
                <div class="hero-actions">
                    <a class="button" href="{{ route('contests.index') }}">All competitions</a>
                    <a class="ghost-button light" href="{{ route('contests.deadline-soon') }}">Closing soon</a>
                    <a class="ghost-button light" href="{{ route('contests.free') }}">Free contests</a>
                </div>
            </div>
            <div class="hero-panel contest-finder-panel" aria-label="Contest finder">
                <p class="eyebrow">Contest finder</p>
                <a href="{{ route('contests.index') }}">All photo competitions <span>{{ $featuredContests->count() }}</span></a>
                <a href="{{ route('contests.deadline-soon') }}">Closing soon <span>{{ $deadlineSoon->count() }}</span></a>
                <a href="{{ route('contests.free') }}">Free contests <span>Open</span></a>
                <a href="{{ route('pricing') }}">Unlock links <span>Pro</span></a>
            </div>
        </div>
    </section>

    <section class="sponsor-section">
        <div class="container">
            @include('frontend.partials.sponsor', ['ads' => $sponsors->get('home_hero'), 'layout' => 'band'])
        </div>
    </section>

    <section class="directory-tabs">
        <div class="container">
            <a href="{{ route('contests.index') }}">All Contests</a>
            <a href="{{ route('contests.deadline-soon') }}">Closing Soon</a>
            <a href="{{ route('contests.free') }}">Free Contests</a>
            <a href="{{ route('contests.paid') }}">Paid Contests</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('contests.submit') }}">Submit Contest</a>
        </div>
    </section>

    <section class="section section-white">
        <div class="container directory-layout">
            <main>
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">Recommended by editors</p>
                        <h2>Featured photography competitions</h2>
                    </div>
                    <a class="text-link" href="{{ route('contests.index') }}">See all</a>
                </div>
                <div class="featured-strip">
                    @forelse ($featuredContests->take(2) as $contest)
                        @include('frontend.contests.partials.card', ['contest' => $contest])
                    @empty
                        <p>No published contests yet.</p>
                    @endforelse
                </div>

                @include('frontend.partials.sponsor', ['ads' => $sponsors->get('home_featured'), 'layout' => 'inline'])

                <div class="section-heading compact-heading">
                    <div>
                        <p class="eyebrow">Fresh additions</p>
                        <h2>New photography competitions</h2>
                    </div>
                </div>
                <div class="directory-list fresh-list">
                    @foreach ($featuredContests->skip(2) as $contest)
                        <a href="{{ route('contests.show', $contest) }}">
                            <span>
                                <strong>{{ $contest->title }}</strong>
                                <small>{{ $contest->category?->name ?? 'Open call' }} / {{ $contest->country?->name ?? 'Global' }}</small>
                            </span>
                            <em>
                                <span>{{ $contest->deadline ? $contest->deadline->diffForHumans(null, true).' left' : 'Open' }}</span>
                                {{ $contest->deadline ? $contest->deadline->format('M d, Y') : 'Rolling' }}
                            </em>
                        </a>
                    @endforeach
                </div>
            </main>

            <aside class="directory-sidebar">
                @include('frontend.partials.sponsor', ['ads' => $sponsors->get('home_sidebar'), 'layout' => 'sidebar'])
                <div class="sidebar-block">
                    <p class="eyebrow">Closing soon</p>
                    <div class="closing-list">
                        @foreach ($deadlineSoon as $contest)
                            <a href="{{ route('contests.show', $contest) }}">
                                <time>{{ $contest->deadline?->format('M d') }}</time>
                                <span>{{ $contest->title }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                <div class="sidebar-block">
                    <p class="eyebrow">Themes</p>
                    <div class="theme-cloud">
                        @foreach ($categories as $category)
                            <a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </section>

    <section class="section section-muted">
        <div class="container guide-layout">
            <div>
                <p class="eyebrow">Photography guide</p>
                <h2>Submit better, faster, and with fewer surprises.</h2>
                <p class="section-copy">Use the blog to compare paid vs free contests, prepare stronger entries, and understand what makes a contest worth your time.</p>
            </div>
            <div class="guide-list">
                @foreach ($posts as $post)
                    <a href="{{ route('blog.show', $post) }}">{{ $post->title }} <span>{{ $post->published_at?->format('M d') }}</span></a>
                @endforeach
            </div>
        </div>
    </section>
@endsection
