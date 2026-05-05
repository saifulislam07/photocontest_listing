@extends('layouts.frontend')

@section('title', ($page->seo_title ?: $page->title).' | '.config('app.name'))
@section('meta_description', $page->seo_description ?: str($page->content)->stripTags()->limit(155))

@section('content')
    @if ($page->slug === 'contact-us')
        <section class="page-hero contact-hero">
            <div class="container page-heading">
                <p class="eyebrow">Contact and submissions</p>
                <h1>Contact us</h1>
                <p class="page-intro">Send contest corrections, partnership requests, source suggestions, or support questions. We review messages manually.</p>
            </div>
        </section>

        <section class="section section-white">
            <div class="container contact-layout">
                <div class="contact-info">
                    <p class="eyebrow">How we can help</p>
                    <h2>Tell us what you found.</h2>
                    <p>{{ $page->content }}</p>
                    <div class="contact-methods">
                        <div>
                            <span>Email</span>
                            <strong>support@photocontests.test</strong>
                        </div>
                        <div>
                            <span>Contest updates</span>
                            <strong>Corrections, sources, deadlines</strong>
                        </div>
                        <div>
                            <span>Response time</span>
                            <strong>Usually within 1-2 business days</strong>
                        </div>
                    </div>
                </div>

                <form class="contact-form" method="post" action="{{ route('contact.submit') }}">
                    @csrf
                    <div>
                        <label for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required>
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="subject">Subject</label>
                        <input id="subject" name="subject" value="{{ old('subject') }}" placeholder="Contest correction, partnership, support">
                        @error('subject')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="7" required>{{ old('message') }}</textarea>
                        @error('message')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="button" type="submit">Send message</button>
                </form>
            </div>
        </section>
    @else
        <article>
            <section class="page-hero">
                <div class="container page-heading">
                    <p class="eyebrow">Information</p>
                    <h1>{{ $page->title }}</h1>
                </div>
            </section>
            <section class="section section-white">
                <div class="container">
                    <div class="prose page-prose">{!! nl2br(e($page->content)) !!}</div>
                </div>
            </section>
        </article>
    @endif
@endsection
