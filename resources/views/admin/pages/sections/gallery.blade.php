<div class="space-y-3">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading</label>
        <input type="text" :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">Gallery Images</span>
            <button type="button" @click="addItem(section, { media_id: null, caption: '' })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Image</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="grid gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-3">
                <input type="number" required placeholder="Media ID *" :name="`sections[${index}][content][items][${itemIdx}][media_id]`" x-model="item.media_id" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" placeholder="Caption" :name="`sections[${index}][content][items][${itemIdx}][caption]`" x-model="item.caption" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <div class="flex items-center justify-end">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
            </div>
        </template>
    </div>
</div>
