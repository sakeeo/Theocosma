<x-layouts.admin title="URL Redirects">
    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                    URL Redirects
                </h1>
                <p class="mt-0.5 text-[13px] text-[#71717A]">
                    Manage 301 permanent and 302 temporary redirects for missing or migrated URLs.
                </p>
            </div>

            <a
                href="{{ route('admin.redirects.create') }}"
                class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#18181B] px-3.5 py-1.5 text-[13px] font-medium text-white hover:bg-[#27272A]"
            >
                <x-lucide-plus class="size-4" />
                <span>Add Redirect</span>
            </a>
        </div>

        <div class="overflow-hidden rounded-[12px] border border-[#E4E4E7] bg-white">
            @if ($redirects->isEmpty())
                <div class="p-10 text-center text-[13px] text-[#71717A]">
                    No URL redirects configured yet.
                </div>
            @else
                <table class="min-w-full divide-y divide-[#E4E4E7] text-left text-[13px]">
                    <thead class="bg-[#FAFAFA] text-[11px] font-semibold tracking-wider text-[#71717A] uppercase">
                        <tr>
                            <th class="px-4 py-3">Source Path</th>
                            <th class="px-4 py-3">Destination URL</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F4F4F5]">
                        @foreach ($redirects as $item)
                            <tr class="hover:bg-[#FAFAFA]">
                                <td class="px-4 py-3 font-mono text-[12px] text-[#09090B]">{{ $item->source_path }}</td>
                                <td class="px-4 py-3 font-mono text-[12px] text-[#52525B]">{{ $item->destination_url }}</td>
                                <td class="px-4 py-3 admin-tabular font-medium">{{ $item->status_code }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded px-2 py-0.5 text-[11px] font-medium {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-600' }}">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.redirects.edit', $item) }}" class="text-[12px] font-medium text-[#4F46E5] hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.redirects.destroy', $item) }}" onsubmit="return confirm('Delete this redirect?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[12px] font-medium text-red-600 hover:underline">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="border-t border-[#E4E4E7] px-4 py-3">
                    {{ $redirects->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
