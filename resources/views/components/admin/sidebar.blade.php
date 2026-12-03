@props([
    'unreadContactsCount' => null,
])

@php
    $user = auth()->user();

    if ($unreadContactsCount === null && $user !== null && $user->can('contacts.manage') && \Illuminate\Support\Facades\Schema::hasTable('contact_submissions')) {
        $unreadContactsCount = \App\Models\ContactSubmission::query()
            ->where('status', \App\Enums\SubmissionStatus::New)
            ->count();
    }

    $unreadContactsCount = (int) ($unreadContactsCount ?? 0);

    $groups = [
        [
            'key' => 'overview',
            'label' => 'Overview',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'admin.dashboard',
                    'active' => 'admin.dashboard',
                    'icon' => 'layout-dashboard',
                    'permissions' => ['dashboard.view'],
                ],
            ],
        ],
        [
            'key' => 'content',
            'label' => 'Content',
            'items' => [
                [
                    'label' => 'Pages',
                    'route' => 'admin.pages.index',
                    'active' => 'admin.pages.*',
                    'icon' => 'file-text',
                    'permissions' => ['pages.create', 'pages.update', 'pages.publish', 'pages.delete'],
                ],
                [
                    'label' => 'Blog Posts',
                    'route' => 'admin.posts.index',
                    'active' => 'admin.posts.*',
                    'icon' => 'newspaper',
                    'permissions' => ['posts.create', 'posts.update', 'posts.publish', 'posts.delete'],
                ],
                [
                    'label' => 'Categories',
                    'route' => 'admin.categories.index',
                    'active' => 'admin.categories.*',
                    'icon' => 'folder-tree',
                    'permissions' => ['categories.manage'],
                ],
                [
                    'label' => 'Media Library',
                    'route' => 'admin.media.index',
                    'active' => 'admin.media.*',
                    'icon' => 'image',
                    'permissions' => ['media.upload', 'media.update', 'media.delete'],
                ],
            ],
        ],
        [
            'key' => 'website',
            'label' => 'Website',
            'items' => [
                [
                    'label' => 'Navigation Menus',
                    'route' => 'admin.menus.index',
                    'active' => 'admin.menus.*',
                    'icon' => 'menu',
                    'permissions' => ['menus.manage'],
                ],
                [
                    'label' => 'URL Redirects',
                    'route' => 'admin.redirects.index',
                    'active' => 'admin.redirects.*',
                    'icon' => 'arrow-right-left',
                    'permissions' => ['seo.manage_technical'],
                ],
                [
                    'label' => 'Contact Submissions',
                    'route' => 'admin.contacts.index',
                    'active' => 'admin.contacts.*',
                    'icon' => 'inbox',
                    'permissions' => ['contacts.manage'],
                    'badge' => $unreadContactsCount > 0 ? $unreadContactsCount : null,
                ],
            ],
        ],
        [
            'key' => 'system',
            'label' => 'System',
            'items' => [
                [
                    'label' => 'Users',
                    'route' => 'admin.users.index',
                    'active' => 'admin.users.*',
                    'icon' => 'users',
                    'permissions' => ['users.manage'],
                ],
                [
                    'label' => 'Roles & Permissions',
                    'route' => 'admin.roles.index',
                    'active' => 'admin.roles.*',
                    'icon' => 'shield-check',
                    'permissions' => ['roles.manage'],
                ],
                [
                    'label' => 'Website Settings',
                    'route' => 'admin.settings.index',
                    'active' => 'admin.settings.*',
                    'icon' => 'settings',
                    'permissions' => ['settings.manage'],
                ],
                [
                    'label' => 'Activity Logs',
                    'route' => 'admin.activity-logs.index',
                    'active' => 'admin.activity-logs.*',
                    'icon' => 'history',
                    'permissions' => ['activity_logs.view'],
                ],
            ],
        ],
    ];
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-[240px] flex-col border-r border-[#E4E4E7] bg-white transition-transform duration-200 lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Admin Navigation"
>
    <div class="flex h-[56px] shrink-0 items-center justify-between border-b border-[#E4E4E7] px-4">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 text-[#09090B]">
            <img
                src="{{ asset('images/theocosma-mark.png') }}"
                alt="{{ config('app.name', 'Theocosma') }}"
                class="size-7 shrink-0 object-contain"
            />
            <span class="flex flex-col">
                <span class="text-[14px] leading-[18px] font-semibold tracking-[-0.01em]">
                    {{ config('app.name', 'Theocosma') }}
                </span>
                <span class="text-[10px] leading-[12px] font-normal text-[#71717A]">
                    {{ config('app.tagline', 'Yoursite under control') }}
                </span>
            </span>
        </a>

        <button
            type="button"
            x-on:click="sidebarOpen = false"
            class="rounded-[8px] p-1 text-[#71717A] hover:bg-[#F4F4F5] hover:text-[#09090B] lg:hidden"
            aria-label="Close navigation"
        >
            <x-lucide-x class="size-4" />
        </button>
    </div>

    <nav class="flex-1 space-y-[20px] overflow-y-auto px-[12px] py-[16px]">
        @foreach ($groups as $group)
            @php
                $visibleItems = array_values(array_filter(
                    $group['items'],
                    fn (array $item): bool => $user !== null && $user->canAny($item['permissions'])
                ));
            @endphp

            @if (count($visibleItems) > 0)
                <div data-sidebar-group="{{ $group['key'] }}">
                    <p class="mb-1.5 px-2.5 text-[11px] leading-[16px] font-semibold tracking-[0.06em] text-[#71717A] uppercase">
                        {{ $group['label'] }}
                    </p>

                    <ul class="space-y-0.5">
                        @foreach ($visibleItems as $item)
                            @php
                                $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                    ? route($item['route'])
                                    : '#';
                                $isActive = request()->routeIs($item['active']);
                            @endphp
                            <li>
                                <a
                                    href="{{ $href }}"
                                    class="group relative flex items-center justify-between rounded-[8px] px-2.5 py-1.5 text-[13px] leading-[20px] transition-colors {{ $isActive ? 'bg-[#F4F4F5] font-medium text-[#09090B]' : 'font-normal text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#09090B]' }}"
                                >
                                    @if ($isActive)
                                        <span class="absolute inset-y-1.5 left-0 w-0.5 rounded-full bg-[#4F46E5]" aria-hidden="true"></span>
                                    @endif

                                    <span class="flex items-center gap-2.5 truncate">
                                        <x-dynamic-component
                                            :component="'lucide-' . $item['icon']"
                                            class="size-4 shrink-0 {{ $isActive ? 'text-[#4F46E5]' : 'text-[#71717A] group-hover:text-[#09090B]' }}"
                                        />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if (! empty($item['badge']))
                                        <x-admin.badge variant="unread" class="admin-tabular">
                                            {{ $item['badge'] }}
                                        </x-admin.badge>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-[#E4E4E7] p-3">
        <a
            href="{{ url('/') }}"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center justify-between rounded-[8px] px-2.5 py-1.5 text-[13px] leading-[20px] text-[#52525B] transition-colors hover:bg-[#F4F4F5] hover:text-[#09090B]"
        >
            <span class="flex items-center gap-2">
                <x-lucide-external-link class="size-4 text-[#71717A]" />
                <span>View Public Site</span>
            </span>
        </a>
    </div>
</aside>
