@extends('layouts.frontend')

@section('title', $title.' | '.config('app.name'))

@section('content')
    <section class="auth-page {{ ($mode ?? 'user') === 'admin' ? 'admin-auth-page' : '' }}">
        <div class="container auth-layout">
            <div class="auth-copy">
                <p class="eyebrow">{{ ($mode ?? 'user') === 'admin' ? 'Backdoor access' : 'Member access' }}</p>
                <h1>{{ $title }}</h1>
                <p>{{ $subtitle }}</p>
                <div class="auth-points">
                    @if (($mode ?? 'user') === 'admin')
                        <span>AdminLTE dashboard</span>
                        <span>Role protected access</span>
                        <span>Contest review workflow</span>
                    @else
                        <span>Save favorite contests</span>
                        <span>Track viewed submission links</span>
                        <span>Manage subscription access</span>
                    @endif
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

                    @if (($mode ?? 'user') !== 'admin')
                        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
                    @endif
                </form>
            </div>
        </div>
    </section>
@endsection
