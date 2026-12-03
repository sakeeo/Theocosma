@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

@php
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
@endphp

<section class="bg-zinc-50 py-16 sm:py-20">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        @if (! empty($content['heading']))
            <h2 class="text-2xl font-bold tracking-tight text-zinc-950 sm:text-3xl">{{ $content['heading'] }}</h2>
        @endif

        @if (count($items) > 0)
            <div class="mt-8 divide-y divide-zinc-200 rounded-xl border border-zinc-200 bg-white">
                @foreach ($items as $idx => $item)
                    <div x-data="{ open: {{ $idx === 0 ? 'true' : 'false' }} }" class="p-5">
                        <button
                            type="button"
                            x-on:click="open = !open"
                            class="flex w-full items-center justify-between gap-4 text-left text-sm font-semibold text-zinc-950 sm:text-base"
                            :aria-expanded="open.toString()"
                        >
                            <span>{{ $item['question'] ?? '' }}</span>
                            <span class="text-zinc-400" x-text="open ? '−' : '+'">+</span>
                        </button>
                        <div x-show="open" x-collapse class="prose-editorial mt-3 text-sm text-zinc-600">
                            {!! $item['answer_html'] ?? '' !!}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
