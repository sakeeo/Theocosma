<x-layouts.admin :title="$page->exists ? 'Edit Page: '.$page->title : 'New Page'">
    <form
        method="POST"
        action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
        x-data="pageEditor({
            initialSections: @js($initialSections),
            sectionTypes: @js($sectionTypes)
        })"
        @submit="markClean()"
        @input="dirty = true"
        class="grid gap-6 lg:grid-cols-3"
    >
        @csrf
        @if ($page->exists)
            @method('PUT')
        @endif

        <div class="space-y-5 lg:col-span-2">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4">
                <div>
                    <label for="title" class="block text-xs font-medium text-zinc-700">Page Title</label>
                    <input id="title" name="title" type="text" required value="{{ old('title', $page->title) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="slug" class="block text-xs font-medium text-zinc-700">Slug (auto-generated if blank)</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $page->slug) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 font-mono text-sm">
                    @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900">Page Sections</h2>
                        <p class="text-xs text-zinc-500">Drag handle to reorder sections. Toggle visibility without deleting content.</p>
                    </div>
                    <button
                        type="button"
                        @click="pickerOpen = true"
                        class="rounded-lg bg-zinc-900 px-3.5 py-2 text-xs font-medium text-white hover:bg-zinc-800"
                    >
                        + Add Section
                    </button>
                </div>

                <div x-ref="sectionList" class="space-y-3">
                    <template x-for="(section, index) in sections" :key="section._uid">
                        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
                            <input type="hidden" :name="`sections[${index}][id]`" :value="section.id || ''">
                            <input type="hidden" :name="`sections[${index}][type]`" :value="section.type">
                            <input type="hidden" :name="`sections[${index}][is_active]`" :value="section.is_active ? '1' : '0'">

                            <div class="flex items-center justify-between gap-3 border-b border-zinc-100 bg-zinc-50 px-4 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <button type="button" class="drag-handle cursor-grab text-zinc-400 hover:text-zinc-700" title="Drag to reorder">&#8942;&#8942;</button>
                                    <span class="rounded bg-zinc-200 px-1.5 py-0.5 font-mono text-[10px] font-medium uppercase text-zinc-700" x-text="section.type"></span>
                                    <input
                                        type="text"
                                        :name="`sections[${index}][title]`"
                                        x-model="section.title"
                                        placeholder="Section label..."
                                        class="border-0 bg-transparent p-0 text-sm font-medium text-zinc-900 focus:ring-0"
                                    >
                                </div>

                                <div class="flex items-center gap-2 text-xs">
                                    <label class="inline-flex items-center gap-1.5 text-zinc-600">
                                        <input type="checkbox" x-model="section.is_active" class="rounded border-zinc-300 text-indigo-600">
                                        <span>Active</span>
                                    </label>
                                    <button type="button" @click="section.expanded = !section.expanded" class="rounded px-2 py-1 text-zinc-600 hover:bg-zinc-200" x-text="section.expanded ? 'Collapse' : 'Expand'"></button>
                                    <button type="button" @click="duplicateSection(index)" class="rounded px-2 py-1 text-zinc-600 hover:bg-zinc-200">Duplicate</button>
                                    <button type="button" @click="removeSection(index)" class="rounded px-2 py-1 text-red-600 hover:bg-red-50">Remove</button>
                                </div>
                            </div>

                            <div x-show="section.expanded" class="p-5 space-y-4">
                                @foreach ($sectionTypes as $typeKey => $meta)
                                    <template x-if="section.type === '{{ $typeKey }}'">
                                        <div class="space-y-4">
                                            @include($meta['admin_partial'])
                                        </div>
                                    </template>
                                @endforeach
                            </div>
                        </div>
                    </template>
                </div>

                <template x-if="sections.length === 0">
                    <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-10 text-center">
                        <p class="text-sm font-medium text-zinc-900">No sections yet</p>
                        <p class="mt-1 text-xs text-zinc-500">Click "+ Add Section" to compose this page from the 11 canonical section blocks.</p>
                    </div>
                </template>
            </div>
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4">
                <h2 class="text-sm font-semibold text-zinc-900">Publishing & Attributes</h2>

                <div>
                    <label for="status" class="block text-xs font-medium text-zinc-700">Status</label>
                    <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            @if ($status === \App\Enums\ContentStatus::Published && ! auth()->user()?->can('pages.publish'))
                                @continue
                            @endif
                            <option value="{{ $status->value }}" @selected(old('status', $page->status?->value ?? \App\Enums\ContentStatus::Draft->value) === $status->value)>
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="template" class="block text-xs font-medium text-zinc-700">Template</label>
                    <select id="template" name="template" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                        @foreach ($templates as $template)
                            <option value="{{ $template }}" @selected(old('template', $page->template) === $template)>{{ ucfirst($template) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="parent_id" class="block text-xs font-medium text-zinc-700">Parent Page</label>
                    <select id="parent_id" name="parent_id" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                        <option value="">None (Root)</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $page->parent_id) === (string) $parent->id)>{{ $parent->title }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-zinc-700">
                    <input type="hidden" name="is_homepage" value="0">
                    <input type="checkbox" name="is_homepage" value="1" @checked(old('is_homepage', $page->is_homepage)) class="rounded border-zinc-300 text-indigo-600">
                    <span>Set as Homepage (/)</span>
                </label>
                @error('is_homepage') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                @if ($page->exists)
                    <div class="border-t border-zinc-100 pt-3 space-y-2">
                        <button
                            type="button"
                            @click="generatePreview('{{ route('admin.pages.preview-link', $page) }}', '{{ csrf_token() }}')"
                            class="w-full rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50"
                        >
                            <span x-text="previewLoading ? 'Generating...' : 'Generate Draft Preview Link'"></span>
                        </button>
                        <template x-if="previewUrl">
                            <a :href="previewUrl" target="_blank" rel="noopener noreferrer" class="block truncate text-xs text-indigo-600 underline" x-text="previewUrl"></a>
                        </template>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                    <a href="{{ route('admin.pages.index') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50">Cancel</a>
                    <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-medium text-white hover:bg-zinc-800">
                        {{ $page->exists ? 'Save Page' : 'Create Page' }}
                    </button>
                </div>
            </div>

            <x-admin.seo-panel :model="$page" />
        </div>

        {{-- Section Picker Modal --}}
        <div
            x-show="pickerOpen"
            x-cloak
            @keydown.escape.window="pickerOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/50 p-4"
        >
            <div @click.outside="pickerOpen = false" class="w-full max-w-3xl rounded-xl border border-zinc-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-3.5">
                    <h3 class="text-sm font-semibold text-zinc-900">Add Section Block</h3>
                    <button type="button" @click="pickerOpen = false" class="text-zinc-500 hover:text-zinc-900">&times;</button>
                </div>
                <div class="grid gap-3 p-5 sm:grid-cols-2 md:grid-cols-3">
                    @foreach ($sectionTypes as $typeKey => $meta)
                        <button
                            type="button"
                            @click="addSection('{{ $typeKey }}')"
                            class="rounded-xl border border-zinc-200 p-3.5 text-left transition hover:border-indigo-500 hover:bg-indigo-50/40"
                        >
                            <p class="text-sm font-semibold text-zinc-900">{{ $meta['label'] }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ $meta['description'] }}</p>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </form>
</x-layouts.admin>
