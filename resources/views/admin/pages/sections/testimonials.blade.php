<div class="space-y-3">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading *</label>
        <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">Testimonials</span>
            <button type="button" @click="addItem(section, { name: '', role: '', company: '', quote: '', avatar_media_id: null })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Testimonial</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="grid gap-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3 sm:grid-cols-2">
                <input type="text" required placeholder="Client Name" :name="`sections[${index}][content][items][${itemIdx}][name]`" x-model="item.name" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" placeholder="Role / Title" :name="`sections[${index}][content][items][${itemIdx}][role]`" x-model="item.role" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="text" placeholder="Company" :name="`sections[${index}][content][items][${itemIdx}][company]`" x-model="item.company" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <input type="number" placeholder="Avatar Media ID" :name="`sections[${index}][content][items][${itemIdx}][avatar_media_id]`" x-model="item.avatar_media_id" class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                <textarea rows="2" required placeholder="Quote" :name="`sections[${index}][content][items][${itemIdx}][quote]`" x-model="item.quote" class="sm:col-span-2 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                <div class="sm:col-span-2 flex justify-end">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
            </div>
        </template>
    </div>
</div>
