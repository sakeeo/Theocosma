@props([
    'name' => 'confirm-modal',
    'title' => 'Confirm Action',
    'description' => 'Are you sure you want to proceed? This action cannot be undone.',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'variant' => 'danger',
    'action' => null,
    'method' => 'DELETE',
])

@php
    $confirmClasses = $variant === 'danger'
        ? 'bg-[#DC2626] text-white hover:bg-red-700 focus-visible:ring-[#DC2626]'
        : 'bg-[#18181B] text-white hover:bg-zinc-800 focus-visible:ring-[#4F46E5]';
@endphp

<div
    x-data="{ open: false }"
    x-on:open-confirm-modal.window="if ($event.detail === '{{ $name }}' || $event.detail?.name === '{{ $name }}') { open = true; }"
    x-on:keydown.escape.window="open = false"
    class="relative"
>
    @if (isset($trigger))
        <div x-on:click="open = true">
            {{ $trigger }}
        </div>
    @endif

    <div
        x-cloak
        x-show="open"
        x-trap.noscroll="open"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $name }}-title"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div
            x-show="open"
            x-transition.opacity
            x-on:click="open = false"
            class="fixed inset-0 bg-zinc-950/40"
            aria-hidden="true"
        ></div>

        <div
            x-show="open"
            x-transition
            class="relative z-10 w-full max-w-md rounded-[10px] border border-[#E4E4E7] bg-white p-5"
        >
            <h2 id="{{ $name }}-title" class="text-[14px] leading-[20px] font-semibold tracking-[-0.01em] text-[#09090B]">
                {{ $title }}
            </h2>

            <p class="mt-2 text-[13px] leading-[20px] text-[#52525B]">
                {{ $description }}
            </p>

            <div class="mt-5 flex items-center justify-end gap-2">
                <button
                    type="button"
                    x-on:click="open = false"
                    class="rounded-[8px] border border-[#D4D4D8] bg-white px-3 py-1.5 text-[13px] leading-[20px] font-medium text-[#09090B] transition-colors hover:bg-[#F4F4F5]"
                >
                    {{ $cancelText }}
                </button>

                @if ($action)
                    <form method="POST" action="{{ $action }}">
                        @csrf
                        @if (strtoupper($method) !== 'POST')
                            @method($method)
                        @endif
                        <button
                            type="submit"
                            class="rounded-[8px] px-3 py-1.5 text-[13px] leading-[20px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $confirmClasses }}"
                        >
                            {{ $confirmText }}
                        </button>
                    </form>
                @else
                    <button
                        type="button"
                        x-on:click="$dispatch('confirmed-{{ $name }}'); open = false"
                        class="rounded-[8px] px-3 py-1.5 text-[13px] leading-[20px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $confirmClasses }}"
                    >
                        {{ $confirmText }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
