<x-layouts.admin title="Media Library">
    <div
        x-data="{
            selected: null,
            showUpload: false,
            selectAsset(asset) {
                this.selected = asset;
            }
        }"
        class="space-y-6"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900">Media Library</h1>
                <p class="mt-1 text-sm text-zinc-500">Centralized reusable images, SVGs, and PDFs across pages, posts, and settings.</p>
            </div>

            @can('media.upload')
                <button
                    type="button"
                    @click="showUpload = !showUpload"
                    class="inline-flex items-center justify-center rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-zinc-800"
                >
                    Upload Media
                </button>
            @endcan
        </div>

        @if ($errors->has('media'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first('media') }}
            </div>
        @endif

        @if ($errors->has('file'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first('file') }}
            </div>
        @endif

        @can('media.upload')
            <div x-show="showUpload" x-cloak class="rounded-xl border border-zinc-200 bg-white p-5">
                <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-4">
                    @csrf
                    <div class="md:col-span-2">
                        <label for="media_file" class="block text-xs font-medium text-zinc-700">File (Max 5 MB)</label>
                        <input
                            id="media_file"
                            name="file"
                            type="file"
                            required
                            class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm text-zinc-900 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-zinc-700"
                        >
                    </div>
                    <div>
                        <label for="media_title" class="block text-xs font-medium text-zinc-700">Title (optional)</label>
                        <input
                            id="media_title"
                            name="title"
                            type="text"
                            value="{{ old('title') }}"
                            class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm text-zinc-900 focus:border-indigo-500 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="media_alt_text" class="block text-xs font-medium text-zinc-700">Alt Text (optional)</label>
                        <input
                            id="media_alt_text"
                            name="alt_text"
                            type="text"
                            value="{{ old('alt_text') }}"
                            class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm text-zinc-900 focus:border-indigo-500 focus:outline-none"
                        >
                    </div>
                    <div class="flex justify-end gap-2 md:col-span-4">
                        <button type="button" @click="showUpload = false" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                            Upload
                        </button>
                    </div>
                </form>
            </div>
        @endcan

        <form method="GET" action="{{ route('admin.media.index') }}" class="flex flex-wrap items-center gap-3">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search by title or alt text..."
                class="w-full max-w-sm rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 focus:border-indigo-500 focus:outline-none"
            >
            <select name="type" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-700">
                <option value="">All types</option>
                <option value="image" @selected($type === 'image')>Images</option>
                <option value="pdf" @selected($type === 'pdf')>PDFs</option>
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">
                Filter
            </button>
        </form>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @if ($assets->isEmpty())
                    <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-12 text-center">
                        <p class="text-sm font-medium text-zinc-900">No media assets found.</p>
                        <p class="mt-1 text-xs text-zinc-500">Upload your first image or document to reuse across the CMS.</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                        @foreach ($assets as $asset)
                            @php
                                $assetPayload = [
                                    'id' => $asset->id,
                                    'title' => $asset->title,
                                    'alt_text' => $asset->alt_text ?? '',
                                    'caption' => $asset->caption ?? '',
                                    'mime_type' => $asset->mime_type,
                                    'size_kb' => round($asset->size_bytes / 1024, 1),
                                    'dimensions' => ($asset->width && $asset->height) ? "{$asset->width}×{$asset->height}" : '—',
                                    'url' => $asset->url(),
                                    'thumb_url' => $asset->url('thumb'),
                                    'usages_count' => (int) $asset->usages_count,
                                    'usages' => $asset->usages->map(fn ($u) => $u->describe())->values()->all(),
                                    'update_url' => route('admin.media.update', $asset),
                                    'delete_url' => route('admin.media.destroy', $asset),
                                ];
                            @endphp
                            <button
                                type="button"
                                @click='selectAsset(@json($assetPayload))'
                                class="group flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white text-left transition hover:border-indigo-400"
                                :class="selected && selected.id === {{ $asset->id }} ? 'ring-2 ring-indigo-600 border-indigo-600' : ''"
                            >
                                <div class="relative aspect-square w-full overflow-hidden bg-zinc-100">
                                    @if (str_starts_with($asset->mime_type, 'image/'))
                                        <img
                                            src="{{ $asset->url('thumb') }}"
                                            alt="{{ $asset->alt_text ?? $asset->title }}"
                                            class="h-full w-full object-cover transition group-hover:scale-105"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-xs font-mono uppercase text-zinc-500">
                                            PDF
                                        </div>
                                    @endif

                                    @if ($asset->usages_count > 0)
                                        <span class="absolute right-2 top-2 rounded-full bg-zinc-900/80 px-2 py-0.5 text-[11px] font-medium text-white tabular-nums">
                                            {{ $asset->usages_count }} used
                                        </span>
                                    @endif
                                </div>
                                <div class="p-2.5">
                                    <p class="truncate text-xs font-medium text-zinc-900">{{ $asset->title }}</p>
                                    <p class="mt-0.5 text-[11px] text-zinc-500 tabular-nums">{{ round($asset->size_bytes / 1024, 1) }} KB</p>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $assets->links() }}
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5">
                <template x-if="!selected">
                    <div class="py-12 text-center text-sm text-zinc-500">
                        Select a media item to inspect metadata, alt text, and usage references.
                    </div>
                </template>

                <template x-if="selected">
                    <div class="space-y-4">
                        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-50">
                            <template x-if="selected.mime_type.startsWith('image/')">
                                <img :src="selected.url" :alt="selected.alt_text || selected.title" class="max-h-48 w-full object-contain">
                            </template>
                            <template x-if="!selected.mime_type.startsWith('image/')">
                                <div class="flex h-32 items-center justify-center font-mono text-xs text-zinc-500" x-text="selected.mime_type"></div>
                            </template>
                        </div>

                        <dl class="grid grid-cols-2 gap-2 text-xs text-zinc-600">
                            <div>
                                <dt class="text-zinc-400">Type</dt>
                                <dd class="font-mono" x-text="selected.mime_type"></dd>
                            </div>
                            <div>
                                <dt class="text-zinc-400">Dimensions</dt>
                                <dd class="tabular-nums" x-text="selected.dimensions"></dd>
                            </div>
                            <div>
                                <dt class="text-zinc-400">Size</dt>
                                <dd class="tabular-nums" x-text="selected.size_kb + ' KB'"></dd>
                            </div>
                            <div>
                                <dt class="text-zinc-400">Usages</dt>
                                <dd class="tabular-nums" x-text="selected.usages_count"></dd>
                            </div>
                        </dl>

                        <template x-if="selected.usages.length > 0">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                <p class="font-medium">Used in:</p>
                                <ul class="mt-1 list-disc pl-4">
                                    <template x-for="usage in selected.usages" :key="usage">
                                        <li x-text="usage"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        @can('media.update')
                            <form method="POST" :action="selected.update_url" class="space-y-3 border-t border-zinc-100 pt-4">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="block text-xs font-medium text-zinc-700">Title</label>
                                    <input type="text" name="title" x-model="selected.title" required class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-zinc-700">Alt Text</label>
                                    <input type="text" name="alt_text" x-model="selected.alt_text" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-zinc-700">Caption</label>
                                    <textarea name="caption" rows="2" x-model="selected.caption" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-1.5 text-sm"></textarea>
                                </div>
                                <button type="submit" class="w-full rounded-lg bg-zinc-900 px-3 py-2 text-xs font-medium text-white hover:bg-zinc-800">
                                    Save Metadata
                                </button>
                            </form>
                        @endcan

                        @can('media.delete')
                            <form method="POST" :action="selected.delete_url" class="border-t border-zinc-100 pt-3">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700 hover:bg-red-100"
                                >
                                    Delete Media Asset
                                </button>
                            </form>
                        @endcan
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
