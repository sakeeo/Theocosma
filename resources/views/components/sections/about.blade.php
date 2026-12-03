@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $mediaId = $content['media_id'] ?? null;
    $asset = ($mediaId && $mediaMap) ? $mediaMap->get((int) $mediaId) : null;
    $imageUrl = $asset ? $asset->url('medium') : '';
    $mediaLeft = ($content['media_position'] ?? 'right') === 'left';
@endphp

<section class="py-16 sm:py-20">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-10 {{ $imageUrl !== '' ? 'lg:grid-cols-2' : '' }}">
            <div class="space-y-4 {{ $mediaLeft && $imageUrl !== '' ? 'lg:order-2' : '' }}">
                @if (! empty($content['eyebrow']))
                    <p class="text-xs font-semibold tracking-wider text-indigo-600 uppercase">
                        {{ $content['eyebrow'] }}
                    </p>
                @endif

                @if (! empty($content['heading']))
                    <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">
                        {{ $content['heading'] }}
                    </h2>
                @endif

                @if (! empty($content['content_html']))
                    <div class="prose-editorial text-sm sm:text-base">
                        {!! $content['content_html'] !!}
                    </div>
                @endif
            </div>

            @if ($imageUrl !== '')
                <div class="{{ $mediaLeft ? 'lg:order-1' : '' }}">
                    <img
                        src="{{ $imageUrl }}"
                        alt="{{ $asset->alt_text ?: ($content['heading'] ?? '') }}"
                        @if ($asset->width) width="{{ $asset->width }}" @endif
                        @if ($asset->height) height="{{ $asset->height }}" @endif
                        @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                        class="w-full rounded-2xl border border-zinc-200 object-cover shadow-sm"
                    >
                </div>
            @endif
        </div>
    </div>
</section>
