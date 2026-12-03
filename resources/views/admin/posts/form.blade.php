<x-layouts.admin :title="$post->exists ? 'Edit Post' : 'New Post'">
    <form
        method="POST"
        action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
        class="grid gap-6 lg:grid-cols-3"
    >
        @csrf
        @if ($post->exists)
            @method('PUT')
        @endif

        <div class="space-y-5 lg:col-span-2">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4">
                <div>
                    <label for="title" class="block text-xs font-medium text-zinc-700">Title</label>
                    <input id="title" name="title" type="text" required value="{{ old('title', $post->title) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="slug" class="block text-xs font-medium text-zinc-700">Slug (auto-generated if blank)</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $post->slug) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 font-mono text-sm">
                    @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="excerpt" class="block text-xs font-medium text-zinc-700">Excerpt</label>
                    <textarea id="excerpt" name="excerpt" rows="2" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">{{ old('excerpt', $post->excerpt) }}</textarea>
                </div>

                <x-admin.rich-editor name="content" :value="old('content', $post->content)" label="Article Content" />
                @error('content') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="space-y-5">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4">
                <h2 class="text-sm font-semibold text-zinc-900">Publishing</h2>

                <div>
                    <label for="status" class="block text-xs font-medium text-zinc-700">Status</label>
                    <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            @if ($status === \App\Enums\ContentStatus::Published && ! auth()->user()?->can('posts.publish'))
                                @continue
                            @endif
                            <option value="{{ $status->value }}" @selected(old('status', $post->status?->value ?? \App\Enums\ContentStatus::Draft->value) === $status->value)>
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-medium text-zinc-700">Category</label>
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                        <option value="">Uncategorized</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $post->category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-admin.media-picker
                    name="featured_media_id"
                    :value="old('featured_media_id', $post->featured_media_id)"
                    label="Featured Image"
                />

                <div class="flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                    <a href="{{ route('admin.posts.index') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50">Cancel</a>
                    <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-medium text-white hover:bg-zinc-800">
                        {{ $post->exists ? 'Save Post' : 'Create Post' }}
                    </button>
                </div>
            </div>

            <x-admin.seo-panel :model="$post" />
        </div>
    </form>
</x-layouts.admin>
