@props([
    'items' => [],
])

@if (count($items) > 0)
    <nav aria-label="Breadcrumb" class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 lg:px-8">
        <ol class="flex flex-wrap items-center gap-2 text-xs text-zinc-500">
            @foreach ($items as $index => $crumb)
                <li class="flex items-center gap-2">
                    @if ($index > 0)
                        <span aria-hidden="true">/</span>
                    @endif
                    @if (! empty($crumb['url']) && $index < count($items) - 1)
                        <a href="{{ $crumb['url'] }}" class="hover:text-zinc-900">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-zinc-900" aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
