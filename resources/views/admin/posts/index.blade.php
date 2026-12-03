<x-layouts.admin title="Blog Posts">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900">Blog Posts</h1>
                <p class="mt-1 text-sm text-zinc-500">Manage articles, drafts, and published blog posts.</p>
            </div>
            @can('posts.create')
                <a href="{{ route('admin.posts.create') }}" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                    New Post
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('admin.posts.index') }}" class="flex flex-wrap items-center gap-3">
            <input
                type="search"
                name="filter[search]"
                value="{{ request('filter.search') }}"
                placeholder="Search title, slug, excerpt..."
                class="w-full max-w-xs rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm"
            >
            <select name="filter[status]" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('filter.status') === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
            <select name="filter[category_id]" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('filter.category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-50">
                Filter
            </button>
        </form>

        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Author</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($posts as $post)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-4 py-3">
                                <p class="font-medium text-zinc-900">{{ $post->title }}</p>
                                <p class="font-mono text-xs text-zinc-400">/{{ $post->slug }}</p>
                            </td>
                            <td class="px-4 py-3 text-zinc-600">{{ $post->category?->name ?? 'Uncategorized' }}</td>
                            <td class="px-4 py-3">
                                <x-admin.badge :variant="$post->status === \App\Enums\ContentStatus::Published ? 'success' : 'neutral'">
                                    {{ ucfirst($post->status->value) }}
                                </x-admin.badge>
                            </td>
                            <td class="px-4 py-3 text-zinc-600">{{ $post->author?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-3">
                                    @can('update', $post)
                                        <a href="{{ route('admin.posts.edit', $post) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Edit</a>
                                    @endcan
                                    @can('delete', $post)
                                        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this post?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-medium text-red-600 hover:text-red-800">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-zinc-500">No posts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $posts->links() }}
    </div>
</x-layouts.admin>
