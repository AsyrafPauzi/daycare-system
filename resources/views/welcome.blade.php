<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <style>
        :root {
            --bg: #faf9f7;
            --surface: #fff;
            --text: #2c2c2a;
            --muted: #5c5c56;
            --accent: #5f7f6b;
            --border: #e8e6e1;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }
        .wrap {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        nav {
            position: absolute;
            top: 0;
            right: 0;
            padding: 1rem 1.25rem;
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        nav a {
            font-size: 0.875rem;
            color: var(--muted);
            text-decoration: none;
            padding: 0.35rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--surface);
        }
        nav a:hover {
            color: var(--text);
            border-color: #c9c5bc;
        }
        main {
            max-width: 32rem;
            text-align: center;
        }
        h1 {
            font-size: 1.75rem;
            font-weight: 600;
            margin: 0 0 0.75rem;
            letter-spacing: -0.02em;
        }
        p {
            margin: 0 0 1rem;
            color: var(--muted);
            font-size: 1rem;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 2rem 1.75rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }
        a.doc {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
        }
        a.doc:hover {
            text-decoration: underline;
        }
        .meta {
            margin-top: 1.25rem;
            font-size: 0.8125rem;
            color: var(--muted);
        }
    </style>
</head>
<body>
    @if (Route::has('login'))
        <nav>
            @auth
                <a href="{{ url('/dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}">Register</a>
                @endif
            @endauth
        </nav>
    @endif

    <div class="wrap">
        <main class="card">
            <h1>{{ config('app.name', 'Laravel') }}</h1>
            <p>
                Server-rendered Blade views. No Vite, npm build, or JavaScript bundler required for this page.
            </p>
            <p>
                <a class="doc" href="https://laravel.com/docs" target="_blank" rel="noopener">Laravel documentation</a>
            </p>
            <p class="meta">Laravel {{ app()->version() }}</p>
        </main>
    </div>
</body>
</html>
