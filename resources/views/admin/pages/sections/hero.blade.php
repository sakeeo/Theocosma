<div class="grid gap-3 sm:grid-cols-2">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Badge</label>
        <input type="text" :name="`sections[${index}][content][badge]`" x-model="section.content.badge" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Background Media ID</label>
        <input type="number" :name="`sections[${index}][content][background_media_id]`" x-model="section.content.background_media_id" placeholder="Media Asset ID" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Background Image URL</label>
        <input type="url" :name="`sections[${index}][content][background_image_url]`" x-model="section.content.background_image_url" placeholder="https://images.pexels.com/..." class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Headline *</label>
        <input type="text" required :name="`sections[${index}][content][headline]`" x-model="section.content.headline" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Subheadline</label>
        <textarea rows="2" :name="`sections[${index}][content][subheadline]`" x-model="section.content.subheadline" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm"></textarea>
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Primary CTA Label</label>
        <input type="text" :name="`sections[${index}][content][primary_cta_label]`" x-model="section.content.primary_cta_label" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Primary CTA URL</label>
        <input type="text" :name="`sections[${index}][content][primary_cta_url]`" x-model="section.content.primary_cta_url" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Secondary CTA Label</label>
        <input type="text" :name="`sections[${index}][content][secondary_cta_label]`" x-model="section.content.secondary_cta_label" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Secondary CTA URL</label>
        <input type="text" :name="`sections[${index}][content][secondary_cta_url]`" x-model="section.content.secondary_cta_url" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
</div>
