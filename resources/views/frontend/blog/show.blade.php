@extends('layouts.frontend')

@section('title', ($post->seo_title ?: $post->title).' | '.config('app.name'))
@section('meta_description', $post->seo_description ?: $post->excerpt ?: str($post->content)->stripTags()->limit(155))

@section('content')
    <article>
        <section class="page-hero blog-hero">
            <div class="container page-heading blog-heading">
                <p class="eyebrow">Blog and news</p>
                <h1>{{ $post->title }}</h1>
                <div class="blog-meta">
                    <span>{{ $post->published_at?->format('F d, Y') ?? $post->created_at?->format('F d, Y') }}</span>
                    @if ($post->excerpt)
                        <span>{{ $post->excerpt }}</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="section section-white">
            <div class="container blog-layout">
                <div class="blog-article prose">
                    {!! nl2br(e($post->content)) !!}
                </div>
                <aside class="action-panel blog-side">
                    <p class="eyebrow">Keep exploring</p>
                    <h2>Find opportunities</h2>
                    <p>Move from guidance to active contests, grants, awards, and open calls.</p>
                    <a class="button" href="{{ route('contests.index') }}">Browse contests</a>
                    <a class="ghost-button" href="{{ route('blog.index') }}">Back to blog</a>
                </aside>
            </div>
        </section>
    </article>
@endsection
