<x-layouts.admin
    title="Activity Logs"
    :breadcrumbs="[['label' => 'System'], ['label' => 'Activity Logs']]"
>
    <div class="flex flex-col gap-1">
        <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
            Activity Logs
        </h1>
        <p class="text-[13px] leading-[20px] text-[#71717A]">
            Audit trail of administrative actions across the CMS.
        </p>
    </div>

    <div class="overflow-hidden rounded-[12px] border border-[#E4E4E7] bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E4E4E7] text-left text-[13px]">
                <thead class="bg-[#FAFAFA] text-[11px] font-semibold tracking-[0.04em] text-[#71717A] uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Timestamp</th>
                        <th scope="col" class="px-4 py-3">Log</th>
                        <th scope="col" class="px-4 py-3">Description</th>
                        <th scope="col" class="px-4 py-3">User</th>
                        <th scope="col" class="px-4 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4E4E7] bg-white">
                    @forelse ($activities as $activity)
                        <tr class="hover:bg-[#FAFAFA]">
                            <td class="whitespace-nowrap px-4 py-3 text-[#52525B]">
                                {{ $activity->created_at?->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-[#09090B]">
                                {{ $activity->log_name }}
                            </td>
                            <td class="px-4 py-3 text-[#09090B]">
                                {{ $activity->description }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-[#52525B]">
                                {{ $activity->causer?->name ?? 'System' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-[12px] text-[#71717A]">
                                {{ $activity->properties->isNotEmpty() ? $activity->properties->toJson() : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-[#71717A]">
                                No activity logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="border-t border-[#E4E4E7] px-4 py-3">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
</x-layouts.admin>
