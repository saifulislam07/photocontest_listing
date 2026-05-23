<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <meta name="description" content="@yield('meta_description', 'Curated photography contests, grants, awards, exhibitions, and open calls.')">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <div class="site-header-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">PC</span>
                <span>{{ config('app.name') }}</span>
            </a>
            <nav aria-label="Primary navigation">
                <a href="{{ route('contests.index') }}">Contests</a>
                <a href="{{ route('contests.free') }}">Free</a>
                <a href="{{ route('contests.deadline-soon') }}">Deadline Soon</a>
                <a href="{{ route('blog.index') }}">Blog</a>
                <a href="{{ route('pricing') }}">Pricing</a>
                <a href="{{ route('contests.submit') }}">Submit Contest</a>
            </nav>
            <div class="header-actions">
                @auth
                    <a class="ghost-button" href="{{ auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'Editor', 'Moderator']) ? route('admin.dashboard') : route('dashboard') }}">Dashboard</a>
                    <form class="logout-form" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="ghost-button logout-button" type="submit">Logout</button>
                    </form>
                @else
                    <a class="ghost-button" href="{{ route('login') }}">Login</a>
                    <a class="button small-button" href="{{ route('register') }}">Join</a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="notice">{{ session('status') }}</div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="site-footer-inner">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Curated photography opportunities from around the world.</p>
            <nav>
                <a href="{{ route('contests.index') }}">Contests</a>
                <a href="{{ route('pricing') }}">Pricing</a>
                <a href="{{ route('blog.index') }}">Blog</a>
            </nav>
        </div>
    </footer>
</body>
</html>
