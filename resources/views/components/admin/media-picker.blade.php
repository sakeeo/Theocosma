@props([
    'name',
    'value' => null,
    'label' => 'Media',
    'imagesOnly' => true,
])

@php
    $selectedAsset = $value ? \App\Models\MediaAsset::query()->with('media')->find($value) : null;
    $initial = $selectedAsset ? [
        'id' => $selectedAsset->id,
        'title' => $selectedAsset->title,
        'alt_text' => $selectedAsset->alt_text,
        'thumb_url' => $selectedAsset->url('thumb'),
        'url' => $selectedAsset->url(),
    ] : null;
@endphp

<div
    x-data="mediaPicker({
        pickerUrl: '{{ route('admin.media.picker') }}',
        uploadUrl: '{{ route('admin.media.store') }}',
        csrfToken: '{{ csrf_token() }}',
        imagesOnly: {{ $imagesOnly ? 'true' : 'false' }},
        initial: @js($initial)
    })"
    class="space-y-2"
>
    @if ($label)
        <label class="block text-xs font-medium text-zinc-700">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" :value="selected ? selected.id : ''">

    <div class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-white p-3">
        <template x-if="selected">
            <img :src="selected.thumb_url || selected.url" :alt="selected.alt_text || selected.title" class="h-14 w-14 rounded-md border border-zinc-200 object-cover">
        </template>
        <template x-if="!selected">
            <div class="flex h-14 w-14 items-center justify-center rounded-md border border-dashed border-zinc-300 bg-zinc-50 text-xs text-zinc-400">
                None
            </div>
        </template>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-zinc-900" x-text="selected ? selected.title : 'No media selected'"></p>
            <p class="truncate text-xs text-zinc-500" x-text="selected && selected.alt_text ? selected.alt_text : 'Choose from library or upload a new file'"></p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="openModal()" class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50">
                Choose
            </button>
            <button type="button" x-show="selected" @click="clear()" class="rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs text-zinc-500 hover:text-red-600">
                Remove
            </button>
        </div>
    </div>

    <div
        x-show="open"
        x-cloak
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4"
    >
        <div @click.outside="open = false" class="flex max-h-[85vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3.5">
                <h3 class="text-sm font-semibold text-zinc-900">Select Media</h3>
                <button type="button" @click="open = false" class="text-sm text-zinc-500 hover:text-zinc-900">&times;</button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-3">
                <input
                    type="search"
                    x-model="search"
                    @input.debounce.300ms="fetchMedia(1)"
                    placeholder="Search title or alt text..."
                    class="w-full max-w-xs rounded-lg border border-zinc-200 px-3 py-1.5 text-sm"
                >
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-zinc-800">
                    <span x-text="uploading ? 'Uploading...' : 'Upload New'"></span>
                    <input type="file" class="hidden" @change="uploadFile($event)" :disabled="uploading">
                </label>
            </div>

            <template x-if="error">
                <div class="mx-5 mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700" x-text="error"></div>
            </template>

            <div class="flex-1 overflow-y-auto p-5">
                <template x-if="loading">
                    <div class="py-12 text-center text-sm text-zinc-500">Loading media...</div>
                </template>

                <template x-if="!loading && items.length === 0">
                    <div class="py-12 text-center text-sm text-zinc-500">No media items found.</div>
                </template>

                <div x-show="!loading && items.length > 0" class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6">
                    <template x-for="item in items" :key="item.id">
                        <button
                            type="button"
                            @click="choose(item)"
                            class="group overflow-hidden rounded-lg border border-zinc-200 text-left transition hover:border-indigo-500"
                            :class="selected && selected.id === item.id ? 'ring-2 ring-indigo-600' : ''"
                        >
                            <div class="aspect-square bg-zinc-100">
                                <img :src="item.thumb_url || item.url" :alt="item.alt_text || item.title" class="h-full w-full object-cover">
                            </div>
                            <p class="truncate p-1.5 text-[11px] font-medium text-zinc-800" x-text="item.title"></p>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
