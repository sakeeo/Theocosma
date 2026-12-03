@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
@endphp

<section class="py-16 sm:py-20">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        @if (! empty($content['heading']))
            <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">{{ $content['heading'] }}</h2>
        @endif

        @if (count($items) > 0)
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    @php
                        $mediaId = $item['media_id'] ?? null;
                        $asset = ($mediaId && $mediaMap) ? $mediaMap->get((int) $mediaId) : null;
                        $imageUrl = $asset ? $asset->url('medium') : '';
                    @endphp
                    @if ($imageUrl !== '')
                        <figure class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $asset->alt_text ?: ($item['caption'] ?? '') }}"
                                @if ($asset->width) width="{{ $asset->width }}" @endif
                                @if ($asset->height) height="{{ $asset->height }}" @endif
                                @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                class="aspect-[4/3] w-full object-cover"
                            >
                            @if (! empty($item['caption']))
                                <figcaption class="px-4 py-2.5 text-xs text-zinc-600">{{ $item['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</section>
