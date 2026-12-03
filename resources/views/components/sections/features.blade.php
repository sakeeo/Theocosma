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
        <div class="max-w-2xl space-y-2">
            @if (! empty($content['heading']))
                <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">{{ $content['heading'] }}</h2>
            @endif
            @if (! empty($content['subheading']))
                <p class="text-sm text-zinc-600 sm:text-base">{{ $content['subheading'] }}</p>
            @endif
        </div>

        @if (count($items) > 0)
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <div class="rounded-xl border border-zinc-200 bg-white p-6">
                        <h3 class="text-base font-semibold text-zinc-950">{{ $item['title'] ?? '' }}</h3>
                        @if (! empty($item['description']))
                            <p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $item['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
