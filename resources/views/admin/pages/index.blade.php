<x-layouts.admin title="Pages">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900">Pages</h1>
                <p class="mt-1 text-sm text-zinc-500">Manage company profile pages, templates, and section-based layouts.</p>
            </div>
            @can('pages.create')
                <a href="{{ route('admin.pages.create') }}" class="inline-flex items-center justify-center rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-800">
                    New Page
                </a>
            @endcan
        </div>

        @if ($errors->has('page'))
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first('page') }}
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.pages.index') }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $status === '' ? 'bg-zinc-900 text-white' : 'bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-50' }}">
                    All ({{ $counts['all'] }})
                </a>
                <a href="{{ route('admin.pages.index', ['status' => 'published']) }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $status === 'published' ? 'bg-zinc-900 text-white' : 'bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-50' }}">
                    Published ({{ $counts['published'] }})
                </a>
                <a href="{{ route('admin.pages.index', ['status' => 'draft']) }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $status === 'draft' ? 'bg-zinc-900 text-white' : 'bg-white border border-zinc-200 text-zinc-700 hover:bg-zinc-50' }}">
                    Draft ({{ $counts['draft'] }})
                </a>
            </div>

            <form method="GET" action="{{ route('admin.pages.index') }}" class="flex items-center gap-2">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search title or slug..."
                    class="w-60 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-sm"
                >
                <button type="submit" class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50">
                    Search
                </button>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-xs font-medium uppercase tracking-wider text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Page</th>
                        <th class="px-4 py-3">Template</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Sections</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($pages as $page)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-zinc-900">{{ $page->title }}</span>
                                    @if ($page->is_homepage)
                                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">Homepage</span>
                                    @endif
                                </div>
                                <p class="font-mono text-xs text-zinc-400">/{{ $page->slug }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-zinc-600">{{ $page->template }}</td>
                            <td class="px-4 py-3">
                                <x-admin.badge :variant="$page->status === \App\Enums\ContentStatus::Published ? 'success' : 'neutral'">
                                    {{ ucfirst($page->status->value) }}
                                </x-admin.badge>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-zinc-600">{{ $page->sections_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-3">
                                    @can('update', $page)
                                        <a href="{{ route('admin.pages.edit', $page) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Edit</a>
                                    @endcan
                                    @can('delete', $page)
                                        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page?')">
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
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-zinc-500">No pages found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $pages->links() }}
    </div>
</x-layouts.admin>
