<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Theocosma'))</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/theocosma-icon-dark.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8">
        <div class="mb-6 text-center">
            <a href="{{ url('/') }}" class="inline-flex flex-col items-center gap-2">
                <img
                    src="{{ asset('images/theocosma-logo.png') }}"
                    alt="{{ config('app.name', 'Theocosma') }}"
                    class="h-10 w-auto object-contain"
                />
                <span class="text-xs font-medium tracking-wide text-slate-500">
                    {{ config('app.tagline', 'Yoursite under control') }}
                </span>
            </a>
        </div>

        <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @yield('content')
        </div>
    </div>
</body>
</html>
