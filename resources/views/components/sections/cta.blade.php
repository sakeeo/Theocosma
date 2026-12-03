@props([
    'content' => [],
    'mediaMap' => null,
    'isFirst' => false,
])

<section class="py-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-zinc-950 px-6 py-12 text-center text-white sm:px-12">
            @if (! empty($content['heading']))
                <h2 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $content['heading'] }}</h2>
            @endif
            @if (! empty($content['description']))
                <p class="mx-auto mt-3 max-w-2xl text-sm text-zinc-300 sm:text-base">{{ $content['description'] }}</p>
            @endif
            @if (! empty($content['button_label']) && ! empty($content['button_url']))
                <div class="mt-6">
                    <a
                        href="{{ $content['button_url'] }}"
                        class="inline-flex items-center rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-zinc-950 transition-colors hover:bg-zinc-200"
                    >
                        {{ $content['button_label'] }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</section>
