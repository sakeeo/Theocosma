@props([
    'generalSettings',
])

@php
    $menuItems = app(\App\Services\Navigation\MenuCacheService::class)->getTree('header');
    $siteName = $generalSettings->site_name ?: config('app.name', 'Theocosma');
    $logoUrl = null;
    if ($generalSettings->logo_media_id) {
        $logoAsset = \App\Models\MediaAsset::query()->with('media')->find($generalSettings->logo_media_id);
        $logoUrl = $logoAsset?->url('medium') ?: $logoAsset?->url();
    }
@endphp

<header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-base font-semibold tracking-tight text-zinc-950">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="h-8 w-auto object-contain" />
            @else
                <img src="{{ asset('images/theocosma-mark.png') }}" alt="{{ $siteName }}" class="size-8 shrink-0 object-contain" />
            @endif
            <span>{{ $siteName }}</span>
        </a>

        <nav class="hidden items-center gap-6 md:flex" aria-label="Main Navigation">
            @foreach ($menuItems as $item)
                @php
                    $hasChildren = $item->relationLoaded('children') && $item->children->isNotEmpty();
                @endphp
                @if ($hasChildren)
                    <div x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" class="relative">
                        <a
                            href="{{ $item->resolvedUrl() }}"
                            target="{{ $item->target->value }}"
                            @if ($item->target->value === '_blank') rel="noopener noreferrer" @endif
                            class="inline-flex items-center gap-1 py-2 text-sm font-medium text-zinc-700 transition-colors hover:text-zinc-950"
                        >
                            <span>{{ $item->label }}</span>
                            <svg class="size-3.5 text-zinc-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <div
                            x-show="open"
                            x-cloak
                            x-transition
                            class="absolute left-0 top-full w-56 rounded-xl border border-zinc-200 bg-white p-1.5 shadow-lg"
                        >
                            @foreach ($item->children as $child)
                                <a
                                    href="{{ $child->resolvedUrl() }}"
                                    target="{{ $child->target->value }}"
                                    @if ($child->target->value === '_blank') rel="noopener noreferrer" @endif
                                    class="block rounded-lg px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950"
                                >
                                    {{ $child->label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a
                        href="{{ $item->resolvedUrl() }}"
                        target="{{ $item->target->value }}"
                        @if ($item->target->value === '_blank') rel="noopener noreferrer" @endif
                        class="text-sm font-medium text-zinc-700 transition-colors hover:text-zinc-950"
                    >
                        {{ $item->label }}
                    </a>
                @endif
            @endforeach
        </nav>

        <button
            type="button"
            x-on:click="mobileOpen = !mobileOpen"
            class="inline-flex items-center justify-center rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 md:hidden"
            aria-label="Toggle Menu"
        >
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    <div x-show="mobileOpen" x-collapse x-cloak class="border-t border-zinc-200 bg-white px-4 py-3 md:hidden">
        <nav class="space-y-1" aria-label="Mobile Navigation">
            @foreach ($menuItems as $item)
                <a
                    href="{{ $item->resolvedUrl() }}"
                    target="{{ $item->target->value }}"
                    @if ($item->target->value === '_blank') rel="noopener noreferrer" @endif
                    class="block rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100"
                >
                    {{ $item->label }}
                </a>
                @if ($item->relationLoaded('children') && $item->children->isNotEmpty())
                    <div class="ml-4 space-y-1 border-l border-zinc-200 pl-3">
                        @foreach ($item->children as $child)
                            <a
                                href="{{ $child->resolvedUrl() }}"
                                target="{{ $child->target->value }}"
                                @if ($child->target->value === '_blank') rel="noopener noreferrer" @endif
                                class="block rounded-lg px-3 py-1.5 text-sm text-zinc-600 hover:bg-zinc-100"
                            >
                                {{ $child->label }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
    </div>
</header>
