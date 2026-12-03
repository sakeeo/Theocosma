<div class="grid gap-3 sm:grid-cols-2">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Eyebrow</label>
        <input type="text" :name="`sections[${index}][content][eyebrow]`" x-model="section.content.eyebrow" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading *</label>
        <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-zinc-700">Content (HTML sanitized on save)</label>
        <textarea rows="4" :name="`sections[${index}][content][content_html]`" x-model="section.content.content_html" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm"></textarea>
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Side Media ID</label>
        <input type="number" :name="`sections[${index}][content][media_id]`" x-model="section.content.media_id" placeholder="Media Asset ID" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-zinc-700">Media Position</label>
        <select :name="`sections[${index}][content][media_position]`" x-model="section.content.media_position" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
            <option value="right">Right</option>
            <option value="left">Left</option>
        </select>
    </div>
</div>
