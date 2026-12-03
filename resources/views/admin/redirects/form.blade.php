<x-layouts.admin :title="$redirect->exists ? 'Edit Redirect' : 'New Redirect'">
    <div class="mx-auto max-w-2xl space-y-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.redirects.index') }}" class="inline-flex size-8 items-center justify-center rounded-[8px] border border-[#E4E4E7] bg-white text-[#52525B] hover:bg-[#F4F4F5]">
                <x-lucide-arrow-left class="size-4" />
            </a>
            <h1 class="text-[20px] leading-[28px] font-semibold tracking-[-0.02em] text-[#09090B]">
                {{ $redirect->exists ? 'Edit URL Redirect' : 'Create URL Redirect' }}
            </h1>
        </div>

        <form
            method="POST"
            action="{{ $redirect->exists ? route('admin.redirects.update', $redirect) : route('admin.redirects.store') }}"
            class="space-y-4 rounded-[12px] border border-[#E4E4E7] bg-white p-6"
        >
            @csrf
            @if ($redirect->exists)
                @method('PUT')
            @endif

            <div>
                <label for="source_path" class="block text-[12px] font-medium text-[#52525B]">Source Path *</label>
                <input
                    id="source_path"
                    type="text"
                    name="source_path"
                    value="{{ old('source_path', $redirect->source_path) }}"
                    placeholder="/old-page"
                    required
                    class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-3 py-1.5 font-mono text-[13px] focus:border-[#4F46E5] focus:outline-none"
                >
                @error('source_path') <p class="mt-1 text-[12px] text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="destination_url" class="block text-[12px] font-medium text-[#52525B]">Destination URL *</label>
                <input
                    id="destination_url"
                    type="text"
                    name="destination_url"
                    value="{{ old('destination_url', $redirect->destination_url) }}"
                    placeholder="/new-page or https://example.com/..."
                    required
                    class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-3 py-1.5 font-mono text-[13px] focus:border-[#4F46E5] focus:outline-none"
                >
                @error('destination_url') <p class="mt-1 text-[12px] text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="status_code" class="block text-[12px] font-medium text-[#52525B]">HTTP Status Code *</label>
                    <select id="status_code" name="status_code" class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-3 py-1.5 text-[13px]">
                        <option value="301" @selected((int) old('status_code', $redirect->status_code) === 301)>301 — Permanent Redirect</option>
                        <option value="302" @selected((int) old('status_code', $redirect->status_code) === 302)>302 — Temporary Redirect</option>
                    </select>
                    @error('status_code') <p class="mt-1 text-[12px] text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-end pb-1.5">
                    <label class="inline-flex items-center gap-2 text-[13px] text-[#09090B]">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $redirect->is_active)) class="rounded border-[#D4D4D8] text-[#4F46E5]">
                        <span>Active</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-[#F4F4F5] pt-4">
                <a href="{{ route('admin.redirects.index') }}" class="rounded-[8px] border border-[#E4E4E7] px-3.5 py-1.5 text-[13px] font-medium text-[#52525B] hover:bg-[#F4F4F5]">Cancel</a>
                <button type="submit" class="rounded-[8px] bg-[#18181B] px-4 py-1.5 text-[13px] font-medium text-white hover:bg-[#27272A]">
                    {{ $redirect->exists ? 'Save Changes' : 'Create Redirect' }}
                </button>
            </div>
        </form>
    </div>
</x-layouts.admin>
