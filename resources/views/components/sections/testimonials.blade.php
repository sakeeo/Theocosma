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
        @if (! empty($content['heading']))
            <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">{{ $content['heading'] }}</h2>
        @endif

        @if (count($items) > 0)
            <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    @php
                        $avatarId = $item['avatar_media_id'] ?? null;
                        $avatar = ($avatarId && $mediaMap) ? $mediaMap->get((int) $avatarId) : null;
                        $avatarUrl = $avatar ? $avatar->url('thumb') : '';
                    @endphp
                    <figure class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-6">
                        <blockquote class="text-sm leading-relaxed text-zinc-700">
                            &ldquo;{{ $item['quote'] ?? '' }}&rdquo;
                        </blockquote>
                        <figcaption class="mt-6 flex items-center gap-3 border-t border-zinc-100 pt-4">
                            @if ($avatarUrl !== '')
                                <img
                                    src="{{ $avatarUrl }}"
                                    alt="{{ $avatar->alt_text ?: ($item['name'] ?? '') }}"
                                    width="40"
                                    height="40"
                                    @if ($isFirst) loading="eager" fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                    class="size-10 rounded-full object-cover"
                                >
                            @endif
                            <div>
                                <p class="text-sm font-semibold text-zinc-950">{{ $item['name'] ?? '' }}</p>
                                @if (! empty($item['role']) || ! empty($item['company']))
                                    <p class="text-xs text-zinc-500">
                                        {{ implode(' · ', array_filter([$item['role'] ?? null, $item['company'] ?? null])) }}
                                    </p>
                                @endif
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </div>
</section>
