@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
@endphp

<section class="bg-zinc-50 py-16 sm:py-20">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl space-y-2">
            @if (! empty($content['heading']))
                <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">
                    {{ $content['heading'] }}
                </h2>
            @endif
            @if (! empty($content['subheading']))
                <p class="text-sm text-zinc-600 sm:text-base">{{ $content['subheading'] }}</p>
            @endif
        </div>

        @if (count($items) > 0)
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    @php
                        $mediaId = $item['media_id'] ?? null;
                        $asset = ($mediaId && $mediaMap) ? $mediaMap->get((int) $mediaId) : null;
                        $imageUrl = $asset ? $asset->url('medium') : '';
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white">
                        @if ($imageUrl !== '')
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $asset->alt_text ?: ($item['title'] ?? '') }}"
                                @if ($asset->width) width="{{ $asset->width }}" @endif
                                @if ($asset->height) height="{{ $asset->height }}" @endif
                                @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                class="h-44 w-full object-cover"
                            >
                        @endif
                        <div class="flex flex-1 flex-col p-6">
                            <h3 class="text-base font-semibold text-zinc-950">{{ $item['title'] ?? '' }}</h3>
                            @if (! empty($item['description']))
                                <p class="mt-2 flex-1 text-sm leading-relaxed text-zinc-600">{{ $item['description'] }}</p>
                            @endif
                            @if (! empty($item['url']))
                                <a href="{{ $item['url'] }}" class="mt-4 inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-700">
                                    Learn more &rarr;
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
