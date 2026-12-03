@props([
    'label',
    'value' => 0,
    'subtitle' => null,
    'href' => null,
    'published' => null,
    'draft' => null,
    'icon' => null,
])

@php
    $hasSplit = $published !== null && $draft !== null;
    $splitTotal = $hasSplit ? max(1, (int) $published + (int) $draft) : 1;
    $publishedPercent = $hasSplit ? round(((int) $published / $splitTotal) * 100) : 0;
@endphp

<div {{ $attributes->merge(['class' => 'rounded-[10px] border border-[#E4E4E7] bg-white p-4 transition-colors hover:border-[#D4D4D8]']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[12px] leading-[16px] font-medium text-[#52525B]">
            {{ $label }}
        </p>

        @if ($href)
            <a href="{{ $href }}" class="text-[12px] leading-[16px] font-medium text-[#4F46E5] hover:underline">
                View
            </a>
        @endif
    </div>

    <div class="mt-2 flex items-baseline gap-2">
        <span class="admin-tabular text-[28px] leading-[32px] font-semibold tracking-[-0.03em] text-[#09090B]">
            {{ $value }}
        </span>
    </div>

    @if ($hasSplit)
        <div class="mt-3 space-y-1.5">
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#F4F4F5]">
                <div class="h-full rounded-full bg-[#047857]" style="width: {{ $publishedPercent }}%"></div>
            </div>
            <div class="admin-tabular flex items-center justify-between text-[12px] leading-[16px] text-[#71717A]">
                <span>{{ $published }} Published</span>
                <span>{{ $draft }} Draft</span>
            </div>
        </div>
    @elseif ($subtitle)
        <p class="mt-2 text-[12px] leading-[16px] text-[#71717A]">
            {{ $subtitle }}
        </p>
    @endif
</div>
