<x-layouts.admin :title="$category->exists ? 'Edit Category' : 'New Category'">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900">{{ $category->exists ? 'Edit Category' : 'New Category' }}</h1>
            <p class="mt-1 text-sm text-zinc-500">Define category details and optional parent hierarchy.</p>
        </div>

        <form
            method="POST"
            action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
            class="space-y-5 rounded-xl border border-zinc-200 bg-white p-6"
        >
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-xs font-medium text-zinc-700">Name</label>
                <input id="name" name="name" type="text" required value="{{ old('name', $category->name) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="slug" class="block text-xs font-medium text-zinc-700">Slug (auto-generated if blank)</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 font-mono text-sm">
                @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="parent_id" class="block text-xs font-medium text-zinc-700">Parent Category</label>
                <select id="parent_id" name="parent_id" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                    <option value="">None (Root)</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-medium text-zinc-700">Description</label>
                <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-zinc-200 px-3 py-2 text-sm">{{ old('description', $category->description) }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                    {{ $category->exists ? 'Save Changes' : 'Create Category' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.admin>
