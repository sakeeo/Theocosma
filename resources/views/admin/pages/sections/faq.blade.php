<div class="space-y-3">
    <div>
        <label class="block text-xs font-medium text-zinc-700">Heading *</label>
        <input type="text" required :name="`sections[${index}][content][heading]`" x-model="section.content.heading" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
    </div>

    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-zinc-700">FAQ Items</span>
            <button type="button" @click="addItem(section, { question: '', answer_html: '' })" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Question</button>
        </div>
        <template x-for="(item, itemIdx) in (section.content.items || [])" :key="itemIdx">
            <div class="space-y-2 rounded-lg border border-zinc-200 bg-zinc-50 p-3">
                <div class="flex items-center gap-2">
                    <input type="text" required placeholder="Question *" :name="`sections[${index}][content][items][${itemIdx}][question]`" x-model="item.question" class="flex-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs">
                    <button type="button" @click="removeItem(section, itemIdx)" class="text-xs text-red-600">Remove</button>
                </div>
                <textarea rows="2" required placeholder="Answer (HTML sanitized on save) *" :name="`sections[${index}][content][items][${itemIdx}][answer_html]`" x-model="item.answer_html" class="w-full rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
            </div>
        </template>
    </div>
</div>
