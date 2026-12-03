<x-layouts.admin
    title="Dashboard"
    :breadcrumbs="[['label' => 'Dashboard']]"
    :unread-contacts-count="$metrics['unreadContacts']"
>
    {{-- Row 1: Header & Quick Actions (DASH-06) --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                Welcome back, {{ auth()->user()->name }}
            </h1>
            <p class="mt-0.5 text-[13px] leading-[20px] text-[#52525B]">
                Manage your company profile pages, articles, media assets, and website settings.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-[8px] border border-[#D4D4D8] bg-white px-3 py-1.5 text-[13px] leading-[20px] font-medium text-[#09090B] transition-colors hover:bg-[#F4F4F5]"
            >
                <x-lucide-external-link class="size-3.5 text-[#71717A]" />
                <span>View Public Site</span>
            </a>

            @can('media.upload')
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('admin.media.index') ? route('admin.media.index') : '#' }}"
                    class="inline-flex items-center gap-1.5 rounded-[8px] border border-[#D4D4D8] bg-white px-3 py-1.5 text-[13px] leading-[20px] font-medium text-[#09090B] transition-colors hover:bg-[#F4F4F5]"
                >
                    <x-lucide-upload class="size-3.5 text-[#71717A]" />
                    <span>Upload Media</span>
                </a>
            @endcan

            @can('posts.create')
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('admin.posts.create') ? route('admin.posts.create') : '#' }}"
                    class="inline-flex items-center gap-1.5 rounded-[8px] border border-[#D4D4D8] bg-white px-3 py-1.5 text-[13px] leading-[20px] font-medium text-[#09090B] transition-colors hover:bg-[#F4F4F5]"
                >
                    <x-lucide-pen-square class="size-3.5 text-[#71717A]" />
                    <span>Write Article</span>
                </a>
            @endcan

            @can('pages.create')
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('admin.pages.create') ? route('admin.pages.create') : '#' }}"
                    class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#18181B] px-3 py-1.5 text-[13px] leading-[20px] font-medium text-white transition-colors hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#4F46E5] focus-visible:ring-offset-2"
                >
                    <x-lucide-plus class="size-3.5" />
                    <span>New Page</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Row 2: 4 KPI Cards (DASH-01..03) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.kpi-card
            label="Total Pages"
            :value="$metrics['pages']['total']"
            :published="$metrics['pages']['published']"
            :draft="$metrics['pages']['draft']"
            :href="\Illuminate\Support\Facades\Route::has('admin.pages.index') ? route('admin.pages.index') : null"
        />

        <x-admin.kpi-card
            label="Total Blog Posts"
            :value="$metrics['posts']['total']"
            :published="$metrics['posts']['published']"
            :draft="$metrics['posts']['draft']"
            :href="\Illuminate\Support\Facades\Route::has('admin.posts.index') ? route('admin.posts.index') : null"
        />

        <x-admin.kpi-card
            label="Unread Contact Messages"
            :value="$metrics['unreadContacts']"
            subtitle="New inquiries awaiting review"
            :href="auth()->user()->can('contacts.manage') && \Illuminate\Support\Facades\Route::has('admin.contacts.index') ? route('admin.contacts.index') : null"
        />

        <x-admin.kpi-card
            label="Media Assets Vault"
            :value="$metrics['mediaCount']"
            subtitle="Uploaded images and documents"
            :href="\Illuminate\Support\Facades\Route::has('admin.media.index') ? route('admin.media.index') : null"
        />
    </div>

    {{-- Row 3: Split 2 Columns (7/12 + 5/12) --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="rounded-[10px] border border-[#E4E4E7] bg-white lg:col-span-7">
            <div class="flex items-center justify-between border-b border-[#E4E4E7] px-4 py-3">
                <h2 class="text-[14px] leading-[20px] font-semibold tracking-[-0.01em] text-[#09090B]">
                    Recent Articles
                </h2>
                @if (\Illuminate\Support\Facades\Route::has('admin.posts.index'))
                    <a href="{{ route('admin.posts.index') }}" class="text-[12px] leading-[16px] font-medium text-[#4F46E5] hover:underline">
                        View all
                    </a>
                @endif
            </div>

            <div class="p-4">
                @if (count($recentPosts) === 0)
                    <p class="py-6 text-center text-[13px] leading-[20px] text-[#71717A]">
                        No articles published yet.
                    </p>
                @else
                    <ul class="divide-y divide-[#F4F4F5]">
                        @foreach ($recentPosts as $post)
                            <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.posts.edit', $post) }}" class="block truncate text-[13px] font-medium text-[#09090B] hover:text-[#4F46E5]">
                                        {{ $post->title }}
                                    </a>
                                    <p class="mt-0.5 truncate text-[12px] text-[#71717A]">
                                        {{ $post->category?->name ?? 'Uncategorized' }} &middot; {{ $post->author?->name ?? 'Unknown' }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded px-2 py-0.5 text-[11px] font-medium {{ $post->status === \App\Enums\ContentStatus::Published ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-600' }}">
                                    {{ ucfirst($post->status->value) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        @can('contacts.manage')
            <section class="rounded-[10px] border border-[#E4E4E7] bg-white lg:col-span-5">
                <div class="flex items-center justify-between border-b border-[#E4E4E7] px-4 py-3">
                    <h2 class="text-[14px] leading-[20px] font-semibold tracking-[-0.01em] text-[#09090B]">
                        Recent Contact Messages
                    </h2>
                    @if (\Illuminate\Support\Facades\Route::has('admin.contacts.index'))
                        <a href="{{ route('admin.contacts.index') }}" class="text-[12px] leading-[16px] font-medium text-[#4F46E5] hover:underline">
                            Open inbox
                        </a>
                    @endif
                </div>

                <div class="p-4">
                    @if (count($recentContacts) === 0)
                        <p class="py-6 text-center text-[13px] leading-[20px] text-[#71717A]">
                            No contact messages yet.
                        </p>
                    @else
                        <ul class="divide-y divide-[#F4F4F5]">
                            @foreach ($recentContacts as $contact)
                                <li class="py-2.5 first:pt-0 last:pb-0">
                                    <a href="{{ route('admin.contacts.show', $contact) }}" class="block group">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="truncate text-[13px] font-medium text-[#09090B] group-hover:text-[#4F46E5]">
                                                {{ $contact->subject }}
                                            </span>
                                            <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $contact->status === \App\Enums\SubmissionStatus::New ? 'bg-indigo-50 text-indigo-700' : 'bg-zinc-100 text-zinc-600' }}">
                                                {{ $contact->status->value }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 truncate text-[12px] text-[#71717A]">
                                            {{ $contact->name }} &middot; {{ $contact->created_at?->diffForHumans() }}
                                        </p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endcan
    </div>
</x-layouts.admin>
