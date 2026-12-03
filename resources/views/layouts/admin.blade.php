<x-layouts.admin
    :title="$title ?? 'Dashboard'"
    :breadcrumbs="$breadcrumbs ?? []"
    :unread-contacts-count="$unreadContactsCount ?? 0"
>
    @hasSection('content')
        @yield('content')
    @else
        {{ $slot ?? '' }}
    @endif
</x-layouts.admin>
