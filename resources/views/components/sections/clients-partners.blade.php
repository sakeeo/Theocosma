@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
@endphp

<section class="py-14">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        @if (! empty($content['heading']))
            <h2 class="text-center text-sm font-semibold tracking-wider text-zinc-500 uppercase">{{ $content['heading'] }}</h2>
        @endif

        @if (count($items) > 0)
            <div class="mt-8 grid grid-cols-2 items-center gap-6 sm:grid-cols-3 md:grid-cols-5">
                @foreach ($items as $item)
                    @php
                        $logoId = $item['logo_media_id'] ?? null;
                        $logo = ($logoId && $mediaMap) ? $mediaMap->get((int) $logoId) : null;
                        $logoUrl = $logo ? $logo->url('thumb') : '';
                    @endphp
                    <div class="flex items-center justify-center rounded-lg border border-zinc-200/70 bg-white p-4">
                        @if (! empty($item['url']))
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center">
                        @endif
                            @if ($logoUrl !== '')
                                <img
                                    src="{{ $logoUrl }}"
                                    alt="{{ $logo->alt_text ?: ($item['name'] ?? '') }}"
                                    @if ($logo->width) width="{{ $logo->width }}" @endif
                                    @if ($logo->height) height="{{ $logo->height }}" @endif
                                    @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                    class="max-h-10 w-auto object-contain"
                                >
                            @else
                                <span class="text-sm font-semibold text-zinc-700">{{ $item['name'] ?? '' }}</span>
                            @endif
                        @if (! empty($item['url']))
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
