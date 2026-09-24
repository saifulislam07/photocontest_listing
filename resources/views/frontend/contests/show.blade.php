@extends('layouts.frontend')

@section('title', ($contest->seo_title ?: $contest->title).' | '.config('app.name'))
@section('meta_description', $contest->seo_description ?: str($contest->description)->stripTags()->limit(155))

@section('content')
    <article>
        <section class="page-hero">
            <div class="container detail">
                <p class="eyebrow">{{ $contest->category?->name ?? 'Photography opportunity' }}</p>
                <h1>{{ $contest->title }}</h1>
                <dl class="facts">
                    <div><dt>Organizer</dt><dd>{{ $contest->organizer ?: 'Not specified' }}</dd></div>
                    <div><dt>Country</dt><dd>{{ $contest->country?->name ?? 'Global' }}</dd></div>
                    <div><dt>Entry fee</dt><dd>{{ $contest->entry_fee > 0 ? $contest->currency.' '.$contest->entry_fee : 'Free' }}</dd></div>
                    <div><dt>Deadline</dt><dd>{{ $contest->deadline?->format('F d, Y') ?? 'Rolling' }}</dd></div>
                    @if ($contest->prize)
                        <div><dt>Prize</dt><dd>{{ $contest->prize }}</dd></div>
                    @endif
                </dl>
            </div>
        </section>
        <section class="section section-white">
            <div class="container detail-layout">
                <div>
                    @if ($contest->banner_path)
                        {{-- Inline so the page needs no asset rebuild. --}}
                        <img src="{{ asset('storage/'.$contest->banner_path) }}" alt="{{ $contest->title }}" style="display:block;width:100%;height:auto;margin-bottom:24px;border-radius:8px">
                    @endif
                    <div class="prose">{!! nl2br(e($contest->description)) !!}</div>
                    @if ($contest->rules)<h2>Rules</h2><div class="prose">{!! nl2br(e($contest->rules)) !!}</div>@endif
                    @if ($contest->eligibility)<h2>Eligibility</h2><div class="prose">{!! nl2br(e($contest->eligibility)) !!}</div>@endif
                    @if ($contest->tags->isNotEmpty())<h2>Themes</h2><div class="prose">{{ $contest->tags->pluck('name')->implode(' · ') }}</div>@endif
                </div>
                <aside class="action-panel">
                    <p class="eyebrow">Official link</p>
                    <h2>Ready to submit?</h2>
                    <p>Unlock the official submission destination and track your daily access limit.</p>
                    <a class="button" rel="nofollow noopener noreferrer" href="{{ route('contests.submission-link', $contest) }}">View submission link</a>
                </aside>
            </div>
        </section>
    </article>
@endsection
