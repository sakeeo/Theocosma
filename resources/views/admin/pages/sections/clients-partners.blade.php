<div class="space-y-3">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading</label>
        <input type="text" :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">Clients & Partners</span>
            <button type="button" @click="addItem(section, { name: '', logo_media_id: null, url: '' })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Client</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="grid gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-4">
                <input type="text" required placeholder="Company Name" :name="`sections[${index}][content][items][${itemIdx}][name]`" x-model="item.name" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="number" placeholder="Logo Media ID" :name="`sections[${index}][content][items][${itemIdx}][logo_media_id]`" x-model="item.logo_media_id" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="url" placeholder="Website URL" :name="`sections[${index}][content][items][${itemIdx}][url]`" x-model="item.url" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <div class="flex items-center justify-end">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
            </div>
        </template>
    </div>
</div>
