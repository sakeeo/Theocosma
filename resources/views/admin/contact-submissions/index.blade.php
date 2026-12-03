<x-layouts.admin title="Contact Submissions">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                    Contact Inbox
                </h1>
                <p class="mt-0.5 text-[13px] text-[#71717A]">
                    Review inquiries submitted through the public contact form.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.contacts.index') }}" class="flex items-center gap-2">
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search sender or subject..."
                    class="w-60 rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-1.5 text-[13px] focus:border-[#4F46E5] focus:outline-none"
                >
                <button type="submit" class="rounded-[8px] bg-[#18181B] px-3 py-1.5 text-[13px] font-medium text-white hover:bg-[#27272A]">
                    Search
                </button>
            </form>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (['' => 'All', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'spam' => 'Spam'] as $key => $label)
                @php
                    $countKey = $key === '' ? 'all' : $key;
                    $active = $statusFilter === $key;
                @endphp
                <a
                    href="{{ route('admin.contacts.index', array_filter(['status' => $key, 'search' => $search])) }}"
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-medium transition-colors {{ $active ? 'bg-[#18181B] text-white' : 'border border-[#E4E4E7] bg-white text-[#52525B] hover:bg-[#F4F4F5]' }}"
                >
                    <span>{{ $label }}</span>
                    <span class="admin-tabular opacity-75">{{ $counts[$countKey] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-12">
            <!-- Left Pane: List -->
            <div class="overflow-hidden rounded-[12px] border border-[#E4E4E7] bg-white lg:col-span-5">
                @if ($submissions->isEmpty())
                    <div class="p-10 text-center text-[13px] text-[#71717A]">
                        No messages found.
                    </div>
                @else
                    <ul class="divide-y divide-[#F4F4F5]">
                        @foreach ($submissions as $item)
                            @php
                                $isSelected = $selected !== null && $selected->id === $item->id;
                                $isUnread = $item->status === \App\Enums\SubmissionStatus::New;
                            @endphp
                            <li>
                                <a
                                    href="{{ route('admin.contacts.show', ['submission' => $item, 'status' => $statusFilter ?: null, 'search' => $search ?: null]) }}"
                                    class="block px-4 py-3.5 transition-colors {{ $isSelected ? 'bg-[#F4F4F5]' : 'hover:bg-[#FAFAFA]' }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-[13px] {{ $isUnread ? 'font-semibold text-[#09090B]' : 'font-medium text-[#3F3F46]' }}">
                                            {{ $item->name }}
                                        </span>
                                        <span class="shrink-0 text-[11px] text-[#71717A]">
                                            {{ $item->created_at?->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[13px] {{ $isUnread ? 'font-medium text-[#09090B]' : 'text-[#52525B]' }}">
                                        {{ $item->subject }}
                                    </p>
                                    <div class="mt-1.5 flex items-center justify-between gap-2">
                                        <span class="truncate text-[12px] text-[#71717A]">{{ $item->email }}</span>
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ match($item->status->value) { 'new' => 'bg-indigo-50 text-indigo-700', 'replied' => 'bg-emerald-50 text-emerald-700', 'spam' => 'bg-red-50 text-red-700', default => 'bg-zinc-100 text-zinc-600' } }}">
                                            {{ $item->status->value }}
                                        </span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t border-[#E4E4E7] px-4 py-3">
                        {{ $submissions->links() }}
                    </div>
                @endif
            </div>

            <!-- Right Pane: Detail -->
            <div class="rounded-[12px] border border-[#E4E4E7] bg-white p-6 lg:col-span-7">
                @if ($selected === null)
                    <div class="flex h-full min-h-[280px] items-center justify-center text-[13px] text-[#71717A]">
                        Select a message to view details.
                    </div>
                @else
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#E4E4E7] pb-4">
                        <div>
                            <h2 class="text-[16px] font-semibold text-[#09090B]">{{ $selected->subject }}</h2>
                            <p class="mt-1 text-[13px] text-[#52525B]">
                                {{ $selected->name }} &lt;{{ $selected->email }}&gt;
                                @if ($selected->company)
                                    &middot; {{ $selected->company }}
                                @endif
                            </p>
                            @if ($selected->phone)
                                <p class="mt-0.5 text-[12px] text-[#71717A]">Phone: {{ $selected->phone }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('admin.contacts.status', $selected) }}" class="flex items-center gap-1.5">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1 text-[12px]">
                                    @foreach (\App\Enums\SubmissionStatus::cases() as $statusCase)
                                        <option value="{{ $statusCase->value }}" @selected($selected->status === $statusCase)>
                                            {{ ucfirst($statusCase->value) }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1 text-[12px] font-medium text-[#09090B] hover:bg-[#F4F4F5]">
                                    Update
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.contacts.destroy', $selected) }}" onsubmit="return confirm('Delete this submission?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-[8px] border border-red-200 bg-red-50 px-2.5 py-1 text-[12px] font-medium text-red-700 hover:bg-red-100">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-5 whitespace-pre-line text-[14px] leading-relaxed text-[#27272A]">
                        {{ $selected->message }}
                    </div>

                    <div class="mt-8 border-t border-[#F4F4F5] pt-4 text-[11px] text-[#71717A]">
                        Received {{ $selected->created_at?->format('M j, Y H:i') }}
                        @if ($selected->ip_address)
                            &middot; IP: <span class="font-mono">{{ $selected->ip_address }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
