@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
@endphp

<section class="bg-zinc-950 py-16 text-white">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        @if (! empty($content['heading']))
            <h2 class="text-center text-2xl font-bold tracking-tight sm:text-3xl">{{ $content['heading'] }}</h2>
        @endif

        @if (count($items) > 0)
            <dl class="mt-10 grid gap-8 text-center sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($items as $item)
                    <div class="space-y-1">
                        <dt class="text-sm text-zinc-400">{{ $item['label'] ?? '' }}</dt>
                        <dd class="text-3xl font-bold tracking-tight tabular-nums sm:text-4xl">
                            {{ $item['value'] ?? '' }}{{ $item['suffix'] ?? '' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
