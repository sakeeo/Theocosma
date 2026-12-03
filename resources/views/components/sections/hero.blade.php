@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $bgId = $content['background_media_id'] ?? null;
    $bgAsset = ($bgId && $mediaMap) ? $mediaMap->get((int) $bgId) : null;
    $bgUrl = $bgAsset
        ? $bgAsset->url('large')
        : trim((string) ($content['background_image_url'] ?? ''));
@endphp

<section class="relative overflow-hidden bg-zinc-950 text-white">
    @if ($bgUrl !== '')
        <img
            src="{{ $bgUrl }}"
            alt="{{ $bgAsset?->alt_text ?: ($content['headline'] ?? '') }}"
            @if ($bgAsset?->width) width="{{ $bgAsset->width }}" @endif
            @if ($bgAsset?->height) height="{{ $bgAsset->height }}" @endif
            @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
            class="absolute inset-0 size-full object-cover object-center"
        >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-linear-to-r from-zinc-950/90 via-zinc-950/75 to-zinc-950/45"
        ></div>
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-linear-to-t from-zinc-950/80 via-transparent to-zinc-950/40"
        ></div>
    @endif

    <div class="relative z-10 mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28 lg:px-8">
        <div class="max-w-3xl space-y-6">
            @if (! empty($content['badge']))
                <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium tracking-wide text-zinc-100 backdrop-blur-sm">
                    {{ $content['badge'] }}
                </span>
            @endif

            @if (! empty($content['headline']))
                <h1 class="text-3xl font-bold tracking-tight text-white sm:text-5xl">
                    {{ $content['headline'] }}
                </h1>
            @endif

            @if (! empty($content['subheadline']))
                <p class="text-base leading-relaxed text-zinc-200 sm:text-lg">
                    {{ $content['subheadline'] }}
                </p>
            @endif

            @if (! empty($content['primary_cta_label']) || ! empty($content['secondary_cta_label']))
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @if (! empty($content['primary_cta_label']) && ! empty($content['primary_cta_url']))
                        <a
                            href="{{ $content['primary_cta_url'] }}"
                            class="inline-flex items-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-zinc-950 shadow-sm transition-colors hover:bg-zinc-200"
                        >
                            {{ $content['primary_cta_label'] }}
                        </a>
                    @endif
                    @if (! empty($content['secondary_cta_label']) && ! empty($content['secondary_cta_url']))
                        <a
                            href="{{ $content['secondary_cta_url'] }}"
                            class="inline-flex items-center rounded-lg border border-white/25 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/15"
                        >
                            {{ $content['secondary_cta_label'] }}
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
