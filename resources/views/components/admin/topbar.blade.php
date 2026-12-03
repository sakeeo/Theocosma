@props([
    'breadcrumbs' => [],
])

@php
    $user = auth()->user();
    $canCreatePage = $user !== null && $user->can('pages.create');
    $canCreatePost = $user !== null && $user->can('posts.create');
    $canUploadMedia = $user !== null && $user->can('media.upload');
    $hasQuickCreate = $canCreatePage || $canCreatePost || $canUploadMedia;
@endphp

<header class="sticky top-0 z-30 flex h-[56px] items-center justify-between gap-4 border-b border-[#E4E4E7] bg-white px-4 lg:px-7">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            x-on:click="sidebarOpen = true"
            class="rounded-[8px] border border-[#E4E4E7] p-1.5 text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#09090B] lg:hidden"
            aria-label="Open navigation"
        >
            <x-lucide-menu class="size-4" />
        </button>

        <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-[13px] leading-[20px]">
            <a href="{{ route('admin.dashboard') }}" class="text-[#71717A] transition-colors hover:text-[#09090B]">
                Admin
            </a>

            @foreach ($breadcrumbs as $crumb)
                <x-lucide-chevron-right class="size-3.5 shrink-0 text-[#D4D4D8]" />
                @if (! empty($crumb['url']) && ! $loop->last)
                    <a href="{{ $crumb['url'] }}" class="truncate text-[#71717A] transition-colors hover:text-[#09090B]">
                        {{ $crumb['label'] }}
                    </a>
                @else
                    <span class="truncate font-medium text-[#09090B]">
                        {{ $crumb['label'] }}
                    </span>
                @endif
            @endforeach
        </nav>
    </div>

    <div class="hidden max-w-xs flex-1 md:block">
        <button
            type="button"
            class="flex w-full items-center justify-between rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] px-3 py-1.5 text-[13px] leading-[20px] text-[#71717A] transition-colors hover:border-[#D4D4D8] hover:text-[#52525B]"
            aria-label="Quick search"
        >
            <span class="flex items-center gap-2">
                <x-lucide-search class="size-3.5" />
                <span>Search pages, posts...</span>
            </span>
            <kbd class="font-mono text-[11px] font-medium text-[#71717A]">⌘K</kbd>
        </button>
    </div>

    <div class="flex items-center gap-2.5">
        @if ($hasQuickCreate)
            <div x-data="{ open: false }" class="relative">
                <button
                    type="button"
                    x-on:click="open = ! open"
                    x-on:click.outside="open = false"
                    class="inline-flex items-center gap-1.5 rounded-[8px] bg-[#18181B] px-3 py-1.5 text-[13px] leading-[20px] font-medium text-white transition-colors hover:bg-zinc-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#4F46E5] focus-visible:ring-offset-2"
                >
                    <x-lucide-plus class="size-3.5" />
                    <span>New</span>
                </button>

                <div
                    x-cloak
                    x-show="open"
                    x-transition
                    class="absolute right-0 mt-1.5 w-48 rounded-[10px] border border-[#E4E4E7] bg-white p-1 shadow-sm"
                >
                    @can('pages.create')
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('admin.pages.create') ? route('admin.pages.create') : '#' }}"
                            class="flex items-center gap-2 rounded-[8px] px-2.5 py-1.5 text-[13px] leading-[20px] text-[#09090B] hover:bg-[#F4F4F5]"
                        >
                            <x-lucide-file-plus class="size-4 text-[#71717A]" />
                            <span>New Page</span>
                        </a>
                    @endcan

                    @can('posts.create')
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('admin.posts.create') ? route('admin.posts.create') : '#' }}"
                            class="flex items-center gap-2 rounded-[8px] px-2.5 py-1.5 text-[13px] leading-[20px] text-[#09090B] hover:bg-[#F4F4F5]"
                        >
                            <x-lucide-pen-square class="size-4 text-[#71717A]" />
                            <span>New Post</span>
                        </a>
                    @endcan

                    @can('media.upload')
                        <a
                            href="{{ \Illuminate\Support\Facades\Route::has('admin.media.index') ? route('admin.media.index') : '#' }}"
                            class="flex items-center gap-2 rounded-[8px] px-2.5 py-1.5 text-[13px] leading-[20px] text-[#09090B] hover:bg-[#F4F4F5]"
                        >
                            <x-lucide-upload class="size-4 text-[#71717A]" />
                            <span>Upload Media</span>
                        </a>
                    @endcan
                </div>
            </div>
        @endif

        @if ($user)
            <div x-data="{ open: false }" class="relative">
                <button
                    type="button"
                    x-on:click="open = ! open"
                    x-on:click.outside="open = false"
                    class="flex items-center gap-2 rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1 text-[13px] leading-[20px] text-[#09090B] transition-colors hover:bg-[#F4F4F5]"
                >
                    <span class="flex size-6 items-center justify-center rounded-full bg-[#F4F4F5] text-[11px] font-semibold text-[#52525B]">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </span>
                    <span class="hidden max-w-[120px] truncate font-medium sm:inline">
                        {{ $user->name }}
                    </span>
                    <x-lucide-chevron-down class="size-3.5 text-[#71717A]" />
                </button>

                <div
                    x-cloak
                    x-show="open"
                    x-transition
                    class="absolute right-0 mt-1.5 w-52 rounded-[10px] border border-[#E4E4E7] bg-white p-1 shadow-sm"
                >
                    <div class="border-b border-[#E4E4E7] px-2.5 py-2">
                        <p class="truncate text-[13px] leading-[20px] font-medium text-[#09090B]">{{ $user->name }}</p>
                        <p class="truncate text-[12px] leading-[16px] text-[#71717A]">{{ $user->email }}</p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-1">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full items-center gap-2 rounded-[8px] px-2.5 py-1.5 text-left text-[13px] leading-[20px] text-[#DC2626] hover:bg-red-50"
                        >
                            <x-lucide-log-out class="size-4" />
                            <span>Sign out</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</header>
