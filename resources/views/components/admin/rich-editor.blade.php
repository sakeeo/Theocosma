@props([
    'name',
    'value' => '',
    'label' => 'Content',
])

<div
    x-data="richEditor({ initialContent: @js((string) $value) })"
    @media-selected.stop="insertImage($event.detail)"
    class="space-y-2"
>
    @if ($label)
        <label class="block text-xs font-medium text-zinc-700">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" :value="content">

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
        <div class="flex flex-wrap items-center gap-1 border-b border-zinc-200 bg-zinc-50 px-2.5 py-2">
            <button type="button" @click="toggleHeading(2)" :class="isActive('heading', { level: 2 }) ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs font-semibold">H2</button>
            <button type="button" @click="toggleHeading(3)" :class="isActive('heading', { level: 3 }) ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs font-semibold">H3</button>
            <button type="button" @click="toggleHeading(4)" :class="isActive('heading', { level: 4 }) ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs font-semibold">H4</button>
            <span class="mx-1 h-4 w-px bg-zinc-200"></span>
            <button type="button" @click="toggleBold()" :class="isActive('bold') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs font-bold">B</button>
            <button type="button" @click="toggleItalic()" :class="isActive('italic') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs italic">I</button>
            <button type="button" @click="toggleUnderline()" :class="isActive('underline') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs underline">U</button>
            <span class="mx-1 h-4 w-px bg-zinc-200"></span>
            <button type="button" @click="toggleBulletList()" :class="isActive('bulletList') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs">UL</button>
            <button type="button" @click="toggleOrderedList()" :class="isActive('orderedList') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs">OL</button>
            <button type="button" @click="toggleBlockquote()" :class="isActive('blockquote') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs">Quote</button>
            <button type="button" @click="setLink()" :class="isActive('link') ? 'bg-zinc-900 text-white' : 'text-zinc-700 hover:bg-zinc-200'" class="rounded px-2 py-1 text-xs">Link</button>
        </div>

        <div x-ref="editor"></div>
    </div>
</div>
