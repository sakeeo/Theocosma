<div class="space-y-3">
    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="block text-xs font-medium text-zinc-700">Heading *</label>
            <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-zinc-700">Subheading</label>
            <input type="text" :name="`sections[${index}][content][subheading]`" x-model="section.content.subheading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
        </div>
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">Feature Items</span>
            <button type="button" @click="addItem(section, { title: '', description: '', icon: '' })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Feature</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="grid gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-3">
                <input type="text" required placeholder="Title" :name="`sections[${index}][content][items][${itemIdx}][title]`" x-model="item.title" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" placeholder="Icon name" :name="`sections[${index}][content][items][${itemIdx}][icon]`" x-model="item.icon" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <div class="flex items-center justify-end">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
                <textarea rows="2" placeholder="Description" :name="`sections[${index}][content][items][${itemIdx}][description]`" x-model="item.description" class="sm:col-span-3 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
            </div>
        </template>
    </div>
</div>
