@props([
    'title' => 'Dashboard',
    'breadcrumbs' => [],
    'unreadContactsCount' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} — {{ config('app.name', 'Theocosma') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/theocosma-icon-dark.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/admin.css', 'resources/js/admin/app.js'])
</head>
<body
    x-data="{ sidebarOpen: false }"
    class="min-h-screen bg-[#FAFAFA] text-[#09090B] antialiased"
>
    <div
        x-cloak
        x-show="sidebarOpen"
        x-transition.opacity
        x-on:click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-zinc-950/30 lg:hidden"
        aria-hidden="true"
    ></div>

    <x-admin.sidebar :unread-contacts-count="$unreadContactsCount" />

    <div class="flex min-h-screen flex-col lg:pl-[240px]">
        <x-admin.topbar :breadcrumbs="$breadcrumbs" />

        <main class="mx-auto w-full max-w-[1160px] flex-1 px-4 py-6 lg:px-[28px] lg:py-[24px]">
            @if (session('status'))
                <div class="mb-5 flex items-center justify-between rounded-[10px] border border-[#E4E4E7] bg-white px-4 py-3 text-[13px] leading-[20px] text-[#09090B]">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 flex items-center justify-between rounded-[10px] border border-red-200 bg-red-50 px-4 py-3 text-[13px] leading-[20px] text-[#DC2626]">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <div class="space-y-[20px]">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
