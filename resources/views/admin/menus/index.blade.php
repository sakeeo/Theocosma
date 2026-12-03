<x-layouts.admin title="Navigation Menus">
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                    Navigation Menus
                </h1>
                <p class="mt-1 text-[13px] text-[#71717A]">
                    Manage hierarchical navigation links for the public website header and footer.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($menus as $menu)
                <div class="flex flex-col justify-between rounded-[12px] border border-[#E4E4E7] bg-white p-5">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-[15px] font-semibold text-[#09090B]">
                                {{ $menu->name }}
                            </h2>
                            <span class="rounded-[6px] bg-[#F4F4F5] px-2 py-0.5 font-mono text-[11px] font-medium text-[#52525B]">
                                {{ $menu->location }}
                            </span>
                        </div>
                        <p class="mt-2 text-[13px] text-[#71717A]">
                            {{ $menu->items_count }} {{ \Illuminate\Support\Str::plural('item', $menu->items_count) }} configured
                        </p>
                    </div>

                    <div class="mt-5 flex justify-end border-t border-[#F4F4F5] pt-4">
                        <a
                            href="{{ route('admin.menus.edit', $menu) }}"
                            class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#18181B] px-3 py-1.5 text-[13px] font-medium text-white transition-colors hover:bg-[#27272A]"
                        >
                            <x-lucide-pencil class="size-3.5" />
                            <span>Configure Menu</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.admin>
