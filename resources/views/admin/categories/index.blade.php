<x-layouts.admin title="Categories">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900">Categories</h1>
                <p class="mt-1 text-sm text-zinc-500">Organize blog posts into hierarchical categories.</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                New Category
            </a>
        </div>

        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3">Parent</th>
                        <th class="px-4 py-3 text-right">Posts</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-4 py-3 font-medium text-zinc-900">{{ $category->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ $category->slug }}</td>
                            <td class="px-4 py-3 text-zinc-600">{{ $category->parent?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-zinc-600">{{ $category->posts_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Edit</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category? Posts in this category will become uncategorized.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-zinc-500">No categories yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $categories->links() }}
    </div>
</x-layouts.admin>
