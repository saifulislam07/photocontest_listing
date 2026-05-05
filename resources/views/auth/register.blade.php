@extends('layouts.frontend')

@section('title', 'Register | '.config('app.name'))

@section('content')
    <section class="auth-page">
        <div class="container auth-layout">
            <div class="auth-copy">
                <p class="eyebrow">Create account</p>
                <h1>Join the photography contest directory.</h1>
                <p>Save opportunities, track submission links, and prepare for deadlines without losing the contests that matter.</p>
                <div class="auth-points">
                    <span>Free daily link views</span>
                    <span>Favorites and history</span>
                    <span>Subscription ready</span>
                </div>
            </div>

            <div class="auth-card">
                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                        @error('name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password">
                        @error('password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                        @error('password_confirmation')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <button class="button auth-submit" type="submit">Create account</button>
                    <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Log in</a></p>
                </form>
            </div>
        </div>
    </section>
@endsection
