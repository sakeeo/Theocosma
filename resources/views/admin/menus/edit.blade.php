<x-layouts.admin :title="'Edit Menu: ' . $menu->name">
    <div
        class="mx-auto max-w-5xl space-y-6"
        x-data="menuBuilder({
            items: @js($initialItems),
            pages: @js($pages->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'slug' => $p->is_homepage ? '/' : '/' . $p->slug])->values()),
        })"
    >
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.menus.index') }}"
                    class="inline-flex size-8 items-center justify-center rounded-[8px] border border-[#E4E4E7] bg-white text-[#52525B] hover:bg-[#F4F4F5]"
                    aria-label="Back to menus"
                >
                    <x-lucide-arrow-left class="size-4" />
                </a>
                <div>
                    <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                        {{ $menu->name }}
                    </h1>
                    <p class="text-[12px] text-[#71717A]">
                        Location: <span class="font-mono text-[#52525B]">{{ $menu->location }}</span> · Up to 3 nesting levels supported
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="addRootItem()"
                    class="inline-flex items-center gap-1.5 rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-1.5 text-[13px] font-medium text-[#09090B] hover:bg-[#F4F4F5]"
                >
                    <x-lucide-plus class="size-4" />
                    <span>Add Top-Level Item</span>
                </button>
                <button
                    type="submit"
                    form="menu-builder-form"
                    class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#18181B] px-3.5 py-1.5 text-[13px] font-medium text-white hover:bg-[#27272A]"
                >
                    <x-lucide-save class="size-4" />
                    <span>Save Menu</span>
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-[10px] border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-red-700">
                <p class="font-medium">Please fix the following errors:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="menu-builder-form" method="POST" action="{{ route('admin.menus.update', $menu) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="rounded-[12px] border border-[#E4E4E7] bg-white p-5">
                <label for="menu-name" class="block text-[12px] font-medium text-[#52525B]">Menu Name</label>
                <input
                    id="menu-name"
                    type="text"
                    name="name"
                    value="{{ old('name', $menu->name) }}"
                    class="mt-1.5 w-full max-w-md rounded-[8px] border border-[#E4E4E7] px-3 py-1.5 text-[13px] text-[#09090B] focus:border-[#4F46E5] focus:outline-none"
                >
            </div>

            <div class="rounded-[12px] border border-[#E4E4E7] bg-white p-5">
                <template x-if="items.length === 0">
                    <div class="py-10 text-center text-[13px] text-[#71717A]">
                        No menu items yet. Click <strong>Add Top-Level Item</strong> to begin.
                    </div>
                </template>

                <div class="space-y-3" x-ref="rootList">
                    <template x-for="(item, idx) in items" :key="item.uid">
                        <div class="rounded-[10px] border border-[#E4E4E7] bg-[#FAFAFA] p-4 space-y-3">
                            <div class="grid gap-3 md:grid-cols-12 md:items-end">
                                <div class="md:col-span-3">
                                    <label class="block text-[11px] font-medium text-[#71717A]">Label</label>
                                    <input
                                        type="text"
                                        x-model="item.label"
                                        :name="`items[${idx}][label]`"
                                        required
                                        class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 text-[13px]"
                                    >
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-[#71717A]">Link Type</label>
                                    <select
                                        x-model="item.link_type"
                                        class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 text-[13px]"
                                    >
                                        <option value="page">Page</option>
                                        <option value="url">Custom URL</option>
                                    </select>
                                </div>
                                <div class="md:col-span-4">
                                    <label class="block text-[11px] font-medium text-[#71717A]">Destination</label>
                                    <template x-if="item.link_type === 'page'">
                                        <select
                                            x-model="item.page_id"
                                            :name="`items[${idx}][page_id]`"
                                            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 text-[13px]"
                                        >
                                            <option value="">Select a page...</option>
                                            <template x-for="page in pages" :key="page.id">
                                                <option :value="page.id" x-text="`${page.title} (${page.slug})`"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="item.link_type !== 'page'">
                                        <input
                                            type="text"
                                            x-model="item.url"
                                            :name="`items[${idx}][url]`"
                                            placeholder="/about or https://..."
                                            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 font-mono text-[12px]"
                                        >
                                    </template>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-[#71717A]">Target</label>
                                    <select
                                        x-model="item.target"
                                        :name="`items[${idx}][target]`"
                                        class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 text-[13px]"
                                    >
                                        <option value="_self">Same tab</option>
                                        <option value="_blank">New tab</option>
                                    </select>
                                </div>
                                <div class="flex items-center justify-end gap-1 md:col-span-1">
                                    <input type="hidden" :name="`items[${idx}][is_active]`" :value="item.is_active ? 1 : 0">
                                    <button type="button" x-on:click="moveItem(items, idx, -1)" class="rounded p-1 text-[#71717A] hover:bg-white" title="Move up">&uarr;</button>
                                    <button type="button" x-on:click="moveItem(items, idx, 1)" class="rounded p-1 text-[#71717A] hover:bg-white" title="Move down">&darr;</button>
                                    <button type="button" x-on:click="addChild(item)" class="rounded p-1 text-[#4F46E5] hover:bg-white" title="Add sub-item">+</button>
                                    <button type="button" x-on:click="items.splice(idx, 1)" class="rounded p-1 text-red-600 hover:bg-white" title="Remove">&times;</button>
                                </div>
                            </div>

                            <!-- Level 2 -->
                            <div class="ml-6 space-y-2 border-l-2 border-[#E4E4E7] pl-4" x-show="item.children.length > 0">
                                <template x-for="(child, cIdx) in item.children" :key="child.uid">
                                    <div class="rounded-[8px] border border-[#E4E4E7] bg-white p-3 space-y-2">
                                        <div class="grid gap-2 md:grid-cols-12 md:items-end">
                                            <div class="md:col-span-3">
                                                <input type="text" x-model="child.label" :name="`items[${idx}][children][${cIdx}][label]`" placeholder="Sub-item label" required class="w-full rounded-[6px] border border-[#E4E4E7] px-2.5 py-1 text-[13px]">
                                            </div>
                                            <div class="md:col-span-2">
                                                <select x-model="child.link_type" class="w-full rounded-[6px] border border-[#E4E4E7] px-2 py-1 text-[12px]">
                                                    <option value="page">Page</option>
                                                    <option value="url">Custom URL</option>
                                                </select>
                                            </div>
                                            <div class="md:col-span-4">
                                                <template x-if="child.link_type === 'page'">
                                                    <select x-model="child.page_id" :name="`items[${idx}][children][${cIdx}][page_id]`" class="w-full rounded-[6px] border border-[#E4E4E7] px-2 py-1 text-[12px]">
                                                        <option value="">Select page...</option>
                                                        <template x-for="page in pages" :key="page.id">
                                                            <option :value="page.id" x-text="`${page.title} (${page.slug})`"></option>
                                                        </template>
                                                    </select>
                                                </template>
                                                <template x-if="child.link_type !== 'page'">
                                                    <input type="text" x-model="child.url" :name="`items[${idx}][children][${cIdx}][url]`" placeholder="/path or https://..." class="w-full rounded-[6px] border border-[#E4E4E7] px-2 py-1 font-mono text-[12px]">
                                                </template>
                                            </div>
                                            <div class="md:col-span-2">
                                                <select x-model="child.target" :name="`items[${idx}][children][${cIdx}][target]`" class="w-full rounded-[6px] border border-[#E4E4E7] px-2 py-1 text-[12px]">
                                                    <option value="_self">Same tab</option>
                                                    <option value="_blank">New tab</option>
                                                </select>
                                            </div>
                                            <div class="flex items-center justify-end gap-1 md:col-span-1">
                                                <input type="hidden" :name="`items[${idx}][children][${cIdx}][is_active]`" :value="child.is_active ? 1 : 0">
                                                <button type="button" x-on:click="addChild(child)" class="rounded p-1 text-[#4F46E5] hover:bg-[#F4F4F5]" title="Add level-3 item">+</button>
                                                <button type="button" x-on:click="item.children.splice(cIdx, 1)" class="rounded p-1 text-red-600 hover:bg-[#F4F4F5]" title="Remove">&times;</button>
                                            </div>
                                        </div>

                                        <!-- Level 3 -->
                                        <div class="ml-6 space-y-2 border-l-2 border-[#E4E4E7] pl-4" x-show="child.children.length > 0">
                                            <template x-for="(grand, gIdx) in child.children" :key="grand.uid">
                                                <div class="grid gap-2 rounded-[6px] border border-[#E4E4E7] bg-[#FAFAFA] p-2.5 md:grid-cols-12 md:items-center">
                                                    <div class="md:col-span-3">
                                                        <input type="text" x-model="grand.label" :name="`items[${idx}][children][${cIdx}][children][${gIdx}][label]`" placeholder="Level 3 label" required class="w-full rounded-[6px] border border-[#E4E4E7] bg-white px-2 py-1 text-[12px]">
                                                    </div>
                                                    <div class="md:col-span-2">
                                                        <select x-model="grand.link_type" class="w-full rounded-[6px] border border-[#E4E4E7] bg-white px-2 py-1 text-[12px]">
                                                            <option value="page">Page</option>
                                                            <option value="url">Custom URL</option>
                                                        </select>
                                                    </div>
                                                    <div class="md:col-span-4">
                                                        <template x-if="grand.link_type === 'page'">
                                                            <select x-model="grand.page_id" :name="`items[${idx}][children][${cIdx}][children][${gIdx}][page_id]`" class="w-full rounded-[6px] border border-[#E4E4E7] bg-white px-2 py-1 text-[12px]">
                                                                <option value="">Select page...</option>
                                                                <template x-for="page in pages" :key="page.id">
                                                                    <option :value="page.id" x-text="`${page.title} (${page.slug})`"></option>
                                                                </template>
                                                            </select>
                                                        </template>
                                                        <template x-if="grand.link_type !== 'page'">
                                                            <input type="text" x-model="grand.url" :name="`items[${idx}][children][${cIdx}][children][${gIdx}][url]`" placeholder="/path or https://..." class="w-full rounded-[6px] border border-[#E4E4E7] bg-white px-2 py-1 font-mono text-[12px]">
                                                        </template>
                                                    </div>
                                                    <div class="md:col-span-2">
                                                        <select x-model="grand.target" :name="`items[${idx}][children][${cIdx}][children][${gIdx}][target]`" class="w-full rounded-[6px] border border-[#E4E4E7] bg-white px-2 py-1 text-[12px]">
                                                            <option value="_self">Same tab</option>
                                                            <option value="_blank">New tab</option>
                                                        </select>
                                                    </div>
                                                    <div class="flex items-center justify-end md:col-span-1">
                                                        <input type="hidden" :name="`items[${idx}][children][${cIdx}][children][${gIdx}][is_active]`" :value="grand.is_active ? 1 : 0">
                                                        <button type="button" x-on:click="child.children.splice(gIdx, 1)" class="rounded p-1 text-red-600 hover:bg-white" title="Remove">&times;</button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </form>
    </div>
</x-layouts.admin>
