<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — @yield('title') — {{ config('app.name', 'Theocosma') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/theocosma-icon-dark.png') }}">
    <style>
        body { margin: 0; font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif; background: #FAFAFA; color: #09090B; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 440px; width: 100%; background: #FFFFFF; border: 1px solid #E4E4E7; border-radius: 12px; padding: 32px; text-align: center; }
        .code { font-family: ui-monospace, SFMono-Regular, monospace; font-size: 13px; font-weight: 600; color: #4F46E5; letter-spacing: 0.05em; }
        h1 { margin: 8px 0 12px; font-size: 22px; font-weight: 600; letter-spacing: -0.02em; }
        p { margin: 0 0 24px; font-size: 14px; line-height: 1.6; color: #52525B; }
        a { display: inline-block; background: #18181B; color: #FFFFFF; text-decoration: none; font-size: 13px; font-weight: 500; padding: 10px 18px; border-radius: 8px; }
        a:hover { background: #27272A; }
    </style>
</head>
<body>
    <main class="card" role="main">
        <div class="code">ERROR @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Return to Homepage</a>
    </main>
</body>
</html>
