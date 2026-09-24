@extends('layouts.frontend')

@section('title', ($contest->seo_title ?: $contest->title).' | '.config('app.name'))
@section('meta_description', $contest->seo_description ?: str($contest->description)->stripTags()->limit(155))

@section('content')
    {{-- Kept here so the page needs no asset rebuild. --}}
    <style>
        .closing-soon { margin-top: 32px; }
        .closing-soon h2 { margin: 0 0 12px; font-size: 18px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #3f4a44; }
        .closing-soon ul { list-style: none; margin: 0; padding: 0; }
        .closing-soon li { margin-bottom: 14px; }
        .closing-soon time { display: block; font-size: 12px; color: #5d6961; }
        .closing-soon a { font-weight: 700; line-height: 1.35; color: #b0101c; }
        .closing-soon a:hover { color: #7d0a13; text-decoration: underline; }
    </style>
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
                <div>
                    {{-- Not sticky here: the Closing soon list below would slide under it. --}}
                    <aside class="action-panel" style="position: static">
                        <p class="eyebrow">Official link</p>
                        <h2>Ready to submit?</h2>
                        <p>Unlock the official submission destination and track your daily access limit.</p>
                        <a class="button" rel="nofollow noopener noreferrer" href="{{ route('contests.submission-link', $contest) }}">View submission link</a>
                    </aside>

                    @if ($closingSoon->isNotEmpty())
                        <section class="closing-soon" aria-labelledby="closing-soon-heading">
                            <h2 id="closing-soon-heading">Closing soon</h2>
                            <ul>
                                @foreach ($closingSoon as $soon)
                                    <li>
                                        <time datetime="{{ $soon->deadline->toDateString() }}">{{ $soon->deadline->format('j F Y') }}</time>
                                        <a href="{{ route('contests.show', $soon) }}">{{ $soon->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            </div>
        </section>
    </article>
@endsection
