<div class="grid gap-3 sm:grid-cols-2">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading *</label>
        <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Subheading</label>
        <input type="text" :name="`sections[${index}][content][subheading]`" x-model="section.content.subheading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Google Maps Embed URL (https:// only)</label>
        <input type="url" :name="`sections[${index}][content][map_embed_url]`" x-model="section.content.map_embed_url" placeholder="https://www.google.com/maps/embed?..." class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <input type="hidden" :name="`sections[${index}][content][show_form]`" :value="section.content.show_form ? '1' : '0'">
        <label class="inline-flex items-center gap-2 text-xs font-medium text-zinc-700">
            <input type="checkbox" x-model="section.content.show_form" class="rounded border-zinc-300 text-indigo-600">
            <span>Show Contact Inquiry Form</span>
        </label>
    </div>
</div>
