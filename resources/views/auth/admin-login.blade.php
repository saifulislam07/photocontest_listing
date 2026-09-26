<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Staff only; keep it out of search results. --}}
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/admin-logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    {{--
        The entrance to the admin panel, so it wears the panel's theme
        (public/css/admin-theme.css): forest, sage and gold on mist, Inter.
        Self-contained on purpose: it shares nothing with the public site's
        layout, menus or build.
    --}}
    <style>
        :root {
            --ink: #17211c;
            --muted: #5d6961;
            --line: #dce3dd;
            --paper: #ffffff;
            --mist: #f2f5ef;
            --forest: #173d32;
            --forest-dark: #10261f;
            --forest-hover: #0f2e25;
            --sage: #87a878;
            --gold: #c49a45;
            --focus: rgba(23, 61, 50, .16);
            --danger: #b42318;
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; margin: 0; }

        body {
            background: var(--mist);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            font-size: 15px;
            -webkit-font-smoothing: antialiased;
        }

        a { color: var(--forest); }

        .shell {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            /* On phones the logo bar keeps its own height; the form gets the rest. */
            grid-template-rows: auto 1fr;
            min-height: 100%;
        }

        /* Brand panel */
        .brand {
            background:
                radial-gradient(120% 80% at 0% 0%, rgba(135, 168, 120, .22), transparent 60%),
                radial-gradient(90% 70% at 100% 100%, rgba(196, 154, 69, .16), transparent 55%),
                var(--forest-dark);
            color: #fff;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            padding: 1rem 1.25rem;
        }

        .brand-mark {
            align-items: center;
            color: #fff;
            display: inline-flex;
            font-size: 1.05rem;
            font-weight: 600;
            gap: .7rem;
            letter-spacing: -.01em;
            text-decoration: none;
        }

        .brand-mark img { border-radius: 10px; height: 36px; width: 36px; }

        .brand-copy { display: none; }

        .eyebrow {
            color: var(--gold);
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .14em;
            margin: 0 0 .75rem;
            text-transform: uppercase;
        }

        .brand-copy h1 {
            font-size: 2.6rem;
            font-weight: 650;
            letter-spacing: -.03em;
            line-height: 1.08;
            margin: 0;
        }

        .brand-copy p {
            color: rgba(255, 255, 255, .7);
            line-height: 1.6;
            margin: 1rem 0 0;
            max-width: 26rem;
        }

        .points { display: grid; gap: .8rem; list-style: none; margin: 2rem 0 0; padding: 0; }

        .points li { align-items: center; color: rgba(255, 255, 255, .85); display: flex; font-size: .9rem; gap: .7rem; }

        .points svg { color: var(--gold); flex-shrink: 0; }

        /* Phones get a slim logo bar; the copy and footer appear from 960px. */
        .brand-foot { color: rgba(255, 255, 255, .45); display: none; font-size: .8rem; margin-top: auto; }

        /* Form side */
        .main {
            align-items: flex-start;
            display: flex;
            justify-content: center;
            padding: 1.75rem 1.25rem 3rem;
        }

        .card {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(16, 38, 31, .04), 0 18px 40px -18px rgba(16, 38, 31, .18);
            max-width: 420px;
            padding: 2rem 1.5rem;
            width: 100%;
        }

        .card h2 { font-size: 1.6rem; font-weight: 650; letter-spacing: -.02em; margin: 0; }

        .card .lead { color: var(--muted); font-size: .9rem; margin: .35rem 0 1.75rem; }

        .alert {
            border-radius: 10px;
            display: flex;
            font-size: .875rem;
            gap: .6rem;
            line-height: 1.45;
            margin-bottom: 1.25rem;
            padding: .75rem .9rem;
        }

        .alert svg { flex-shrink: 0; margin-top: 1px; }

        .alert-error { background: #fdecea; border: 1px solid #f6cdc8; color: #9b1c12; }

        .alert-ok { background: #e3f1e7; border: 1px solid #c7e3cf; color: #1e6b3a; }

        .field { margin-bottom: 1.15rem; }

        .field label { display: block; font-size: .8125rem; font-weight: 600; margin-bottom: .4rem; }

        .control { position: relative; }

        .control input {
            background: var(--paper);
            border: 1px solid #cfd8d0;
            border-radius: 10px;
            color: var(--ink);
            font: inherit;
            padding: .75rem .9rem;
            transition: border-color .15s ease, box-shadow .15s ease;
            width: 100%;
        }

        .control input:hover { border-color: #b7c4b9; }

        .control input:focus { border-color: var(--forest); box-shadow: 0 0 0 4px var(--focus); outline: 0; }

        .control input[aria-invalid="true"] { border-color: var(--danger); }

        .control input[aria-invalid="true"]:focus { box-shadow: 0 0 0 4px rgba(180, 35, 24, .14); }

        .control .reveal {
            background: transparent;
            border: 0;
            border-radius: 8px;
            color: var(--muted);
            cursor: pointer;
            font: inherit;
            font-size: .78rem;
            font-weight: 600;
            padding: .35rem .6rem;
            position: absolute;
            right: .35rem;
            top: 50%;
            transform: translateY(-50%);
        }

        .control .reveal:hover { background: var(--mist); color: var(--ink); }

        .control .reveal:focus-visible { box-shadow: 0 0 0 3px var(--focus); outline: 0; }

        .has-reveal input { padding-right: 4.2rem; }

        .row {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            font-size: .875rem;
            gap: .75rem;
            justify-content: space-between;
            margin: .25rem 0 1.5rem;
        }

        .check { align-items: center; cursor: pointer; display: inline-flex; gap: .5rem; }

        .check input { accent-color: var(--forest); height: 16px; margin: 0; width: 16px; }

        .row a { font-weight: 500; text-decoration: none; }

        .row a:hover { text-decoration: underline; }

        .submit {
            align-items: center;
            background: var(--forest);
            border: 0;
            border-radius: 10px;
            color: #fff;
            cursor: pointer;
            display: flex;
            font: inherit;
            font-weight: 600;
            gap: .5rem;
            justify-content: center;
            padding: .85rem 1rem;
            transition: background-color .15s ease, box-shadow .15s ease;
            width: 100%;
        }

        .submit:hover { background: var(--forest-hover); }

        .submit:focus-visible { box-shadow: 0 0 0 4px var(--focus); outline: 0; }

        .submit[disabled] { cursor: wait; opacity: .75; }

        .back {
            border-top: 1px solid #edf1ec;
            color: var(--muted);
            display: block;
            font-size: .85rem;
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            text-align: center;
            text-decoration: none;
        }

        .back:hover { color: var(--ink); }

        @media (min-width: 960px) {
            .shell { grid-template-columns: minmax(380px, 44%) minmax(0, 1fr); grid-template-rows: none; }

            .main { align-items: center; }

            .brand { padding: 2.5rem 3rem; }

            .brand-copy { display: block; margin-block: auto; }

            .brand-foot { display: block; }

            .card { padding: 2.5rem 2.25rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <aside class="brand">
            <a class="brand-mark" href="{{ url('/') }}">
                <img src="{{ asset('images/admin-logo.svg') }}" alt="">
                {{ config('adminlte.logo', config('app.name')) }}
            </a>

            <div class="brand-copy">
                <p class="eyebrow">Staff area</p>
                <h1>Run the contest board.</h1>
                <p>Review imported and submitted contests, choose what leads the homepage, and keep the listings accurate.</p>
                <ul class="points">
                    @foreach (['Review and publish contests', 'Pick featured and slider contests', 'Access by staff role only'] as $point)
                        <li>
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m5 12l5 5L20 7"/></svg>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="brand-foot">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </aside>

        <main class="main">
            <div class="card">
                <p class="eyebrow">Admin login</p>
                <h2>Welcome back</h2>
                <p class="lead">Sign in with your staff account.</p>

                @if (session('status'))
                    <div class="alert alert-ok" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-error" role="alert" id="login-error">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 1 0 0 20a10 10 0 0 0 0-20m0 15a1.25 1.25 0 1 1 0-2.5a1.25 1.25 0 0 1 0 2.5m1-5a1 1 0 0 1-2 0V7a1 1 0 0 1 2 0z"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" data-login-form>
                    @csrf

                    <div class="field">
                        <label for="email">Email</label>
                        <div class="control">
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                @error('email') aria-invalid="true" aria-describedby="login-error" @enderror>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="control has-reveal">
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                            <button type="button" class="reveal" aria-controls="password" aria-pressed="false" data-reveal>Show</button>
                        </div>
                    </div>

                    <div class="row">
                        <label class="check" for="remember_me">
                            <input id="remember_me" type="checkbox" name="remember" value="1">
                            <span>Remember me</span>
                        </label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}">Forgot password?</a>
                        @endif
                    </div>

                    <button class="submit" type="submit">Sign in to admin</button>
                </form>

                <a class="back" href="{{ url('/') }}">&larr; Back to the website</a>
            </div>
        </main>
    </div>

    <script>
        // Progressive enhancement only: the form works without it.
        (function () {
            var toggle = document.querySelector('[data-reveal]');
            var password = document.getElementById('password');

            if (toggle && password) {
                toggle.addEventListener('click', function () {
                    var show = password.type === 'password';
                    password.type = show ? 'text' : 'password';
                    toggle.textContent = show ? 'Hide' : 'Show';
                    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            }

            var form = document.querySelector('[data-login-form]');

            if (form) {
                form.addEventListener('submit', function () {
                    var button = form.querySelector('.submit');
                    button.disabled = true;
                    button.textContent = 'Signing in…';
                });
            }
        })();
    </script>
</body>
</html>
