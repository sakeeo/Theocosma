@props([
    'title' => null,
    'description' => null,
    'seoModel' => null,
    'jsonLdScripts' => [],
    'isPreview' => false,
])

@php
    $generalSettings = app(\App\Settings\GeneralSettings::class);
    $companySettings = app(\App\Settings\CompanySettings::class);
    $socialSettings = app(\App\Settings\SocialSettings::class);
    $siteName = $generalSettings->site_name ?: config('app.name', 'Theocosma');
    $pageTitle = $title ? "{$title} — {$siteName}" : $siteName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $generalSettings->default_locale ?: app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/theocosma-icon-dark.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @if ($seoModel !== null)
        {!! seo($seoModel->getDynamicSEOData()) !!}
    @else
        <title>{{ $pageTitle }}</title>
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif
    @endif
    @if ($isPreview)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @foreach ($jsonLdScripts as $script)
        {!! $script !!}
    @endforeach
    @stack('head')
    @vite(['resources/css/public.css', 'resources/js/public/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white text-zinc-950 antialiased">
    @if ($isPreview)
        <div class="bg-amber-500 px-4 py-2 text-center text-xs font-semibold tracking-wide text-zinc-950">
            DRAFT PREVIEW MODE — This page is not publicly published.
        </div>
    @endif

    <x-public.header :generalSettings="$generalSettings" />

    <main class="flex-1">
        {{ $slot }}
    </main>

    <x-public.footer
        :generalSettings="$generalSettings"
        :companySettings="$companySettings"
        :socialSettings="$socialSettings"
    />
</body>
</html>
