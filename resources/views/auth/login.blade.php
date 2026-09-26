@extends('layouts.frontend')

@section('title', $title.' | '.config('app.name'))

@section('content')
    {{-- Member login. The staff entrance (/backdoor) has its own page: auth/admin-login. --}}
    <section class="auth-page">
        <div class="container auth-layout">
            <div class="auth-copy">
                <p class="eyebrow">Member access</p>
                <h1>{{ $title }}</h1>
                <p>{{ $subtitle }}</p>
                <div class="auth-points">
                    <span>Save favorite contests</span>
                    <span>Track viewed submission links</span>
                    <span>Manage subscription access</span>
                </div>
            </div>

            <div class="auth-card">
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ $action }}">
                    @csrf

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password">
                        @error('password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="auth-row">
                        <label class="check-label" for="remember_me">
                            <input id="remember_me" type="checkbox" name="remember">
                            <span>Remember me</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}">Forgot password?</a>
                        @endif
                    </div>

                    <button class="button auth-submit" type="submit">Log in</button>

                    <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
                </form>
            </div>
        </div>
    </section>
@endsection
