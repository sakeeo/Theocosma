@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $styles = match ($variant) {
        'published', 'success' => 'bg-[#ECFDF5] text-[#047857]',
        'draft', 'warning' => 'bg-[#FEF3C7] text-[#B45309]',
        'unread', 'info' => 'bg-[#EEF2FF] text-[#4338CA]',
        'danger', 'error' => 'bg-red-50 text-[#DC2626]',
        default => 'bg-[#F4F4F5] text-[#52525B]',
    };

    $dotColor = match ($variant) {
        'published', 'success' => 'bg-[#047857]',
        'draft', 'warning' => 'bg-[#B45309]',
        'unread', 'info' => 'bg-[#4338CA]',
        'danger', 'error' => 'bg-[#DC2626]',
        default => 'bg-[#71717A]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[12px] leading-[16px] font-medium {$styles}"]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
