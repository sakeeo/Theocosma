<div class="space-y-3">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading</label>
        <input type="text" :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">Metric Items *</span>
            <button type="button" @click="addItem(section, { value: '', suffix: '', label: '' })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Metric</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="grid gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-4">
                <input type="text" required placeholder="Value (e.g. 250)" :name="`sections[${index}][content][items][${itemIdx}][value]`" x-model="item.value" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" placeholder="Suffix (e.g. +)" :name="`sections[${index}][content][items][${itemIdx}][suffix]`" x-model="item.suffix" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" required placeholder="Label" :name="`sections[${index}][content][items][${itemIdx}][label]`" x-model="item.label" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <div class="flex items-center justify-end">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
            </div>
        </template>
    </div>
</div>
