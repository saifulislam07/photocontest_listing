@extends('layouts.frontend')

@section('title', 'Blog and news | '.config('app.name'))

@section('content')
    <section class="page-hero">
        <div class="container page-heading">
            <p class="eyebrow">Guides and updates</p>
            <h1>Blog and news</h1>
        </div>
    </section>
    <section class="section section-white">
        <div class="container compact-list">
            @foreach ($posts as $post)
                <a href="{{ route('blog.show', $post) }}">{{ $post->title }} <span>{{ $post->published_at?->format('M d, Y') }}</span></a>
            @endforeach
            <div class="pagination-wrap">{{ $posts->links() }}</div>
        </div>
    </section>
@endsection
