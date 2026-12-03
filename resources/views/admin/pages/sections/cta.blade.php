<div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Heading *</label>
        <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Description</label>
        <textarea rows="2" :name="`sections[${index}][content][description]`" x-model="section.content.description" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm"></textarea>
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Button Label *</label>
        <input type="text" required :name="`sections[${index}][content][button_label]`" x-model="section.content.button_label" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Button URL *</label>
        <input type="text" required :name="`sections[${index}][content][button_url]`" x-model="section.content.button_url" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
</div>
