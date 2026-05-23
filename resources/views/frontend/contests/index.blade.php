@extends('layouts.frontend')

@section('title', ($heading ?? 'Photography contests').' | '.config('app.name'))

@section('content')
    <section class="page-hero directory-page-hero">
        <div class="container page-heading">
            <p class="eyebrow">Photo competition search engine</p>
            <h1>{{ $heading ?? 'List of photography contests' }}</h1>
            <form method="get" action="{{ route('contests.index') }}" class="search">
                <input name="q" value="{{ request('q') }}" placeholder="Search by title, organizer, theme">
                <button class="button" type="submit">Search</button>
            </form>
            <div class="filter-links">
                <a href="{{ route('contests.index') }}">All</a>
                <a href="{{ route('contests.deadline-soon') }}">Closing soon</a>
                <a href="{{ route('contests.free') }}">Free</a>
                <a href="{{ route('contests.paid') }}">Paid</a>
            </div>
        </div>
    </section>

    <section class="section section-white">
        <div class="container directory-layout">
            <main>
                @include('frontend.partials.sponsor', ['ads' => ($sponsors ?? collect())->get('contests_top'), 'layout' => 'inline'])

                <div class="directory-list contest-directory-list">
                    @forelse ($contests as $contest)
                        <a href="{{ route('contests.show', $contest) }}">
                            <span>
                                <strong>{{ $contest->title }}</strong>
                                <small>{{ $contest->organizer ?: 'Organizer not specified' }} / {{ $contest->category?->name ?? 'Open call' }}</small>
                            </span>
                            <em>{{ $contest->deadline ? 'Deadline '.$contest->deadline->format('M d, Y') : 'Rolling' }}</em>
                        </a>
                    @empty
                        <p>No contests found.</p>
                    @endforelse
                </div>
                <div class="pagination-wrap">{{ $contests->links() }}</div>
            </main>
            <aside class="directory-sidebar">
                @include('frontend.partials.sponsor', ['ads' => ($sponsors ?? collect())->get('contests_sidebar'), 'layout' => 'sidebar'])
                <div class="sidebar-block">
                    <p class="eyebrow">Quick links</p>
                    <div class="theme-cloud">
                        <a href="{{ route('contests.index') }}">All contests</a>
                        <a href="{{ route('contests.deadline-soon') }}">Closing soon</a>
                        <a href="{{ route('contests.free') }}">Free contests</a>
                        <a href="{{ route('pricing') }}">Unlock links</a>
                    </div>
                </div>
            </aside>
        </div>
    </section>
@endsection
