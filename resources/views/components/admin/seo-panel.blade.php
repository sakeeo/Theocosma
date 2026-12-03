@props([
    'model' => null,
])

@php
    $seo = $model !== null && $model->relationLoaded('seo') ? $model->getRelation('seo') : null;
    $seoTitle = old('seo.title', is_object($seo) ? ($seo->title ?? '') : '');
    $seoDescription = old('seo.description', is_object($seo) ? ($seo->description ?? '') : '');
    $seoCanonical = old('seo.canonical_url', is_object($seo) ? ($seo->canonical_url ?? '') : '');
    $seoRobots = old('seo.robots', is_object($seo) ? ($seo->robots ?? 'index, follow') : 'index, follow');
    $seoOgMediaId = old('seo.og_media_id', is_object($seo) ? ($seo->og_media_id ?? '') : '');
@endphp

<div
    x-data="{
        title: @js($seoTitle),
        description: @js($seoDescription),
    }"
    class="rounded-[12px] border border-[#E4E4E7] bg-white p-4 space-y-3.5"
>
    <div class="flex items-center justify-between border-b border-[#F4F4F5] pb-2.5">
        <h3 class="text-[13px] font-semibold text-[#09090B]">SEO &amp; Open Graph</h3>
        <span class="text-[11px] text-[#71717A]">Optional overrides</span>
    </div>

    <div>
        <div class="flex items-center justify-between">
            <label for="seo-title" class="text-[12px] font-medium text-[#52525B]">Meta Title</label>
            <span
                class="admin-tabular text-[11px]"
                :class="title.length >= 50 && title.length <= 60 ? 'text-emerald-600' : (title.length > 60 ? 'text-amber-600' : 'text-[#71717A]')"
                x-text="`${title.length} / 60`"
            ></span>
        </div>
        <input
            id="seo-title"
            type="text"
            name="seo[title]"
            x-model="title"
            maxlength="255"
            placeholder="Defaults to page title + site suffix"
            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-2.5 py-1.5 text-[13px] focus:border-[#4F46E5] focus:outline-none"
        >
        @error('seo.title') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <div class="flex items-center justify-between">
            <label for="seo-description" class="text-[12px] font-medium text-[#52525B]">Meta Description</label>
            <span
                class="admin-tabular text-[11px]"
                :class="description.length >= 150 && description.length <= 160 ? 'text-emerald-600' : (description.length > 160 ? 'text-amber-600' : 'text-[#71717A]')"
                x-text="`${description.length} / 160`"
            ></span>
        </div>
        <textarea
            id="seo-description"
            name="seo[description]"
            x-model="description"
            rows="3"
            maxlength="320"
            placeholder="Defaults to excerpt or global SEO description"
            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-2.5 py-1.5 text-[13px] focus:border-[#4F46E5] focus:outline-none"
        ></textarea>
        @error('seo.description') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="seo-canonical" class="block text-[12px] font-medium text-[#52525B]">Canonical URL</label>
        <input
            id="seo-canonical"
            type="url"
            name="seo[canonical_url]"
            value="{{ $seoCanonical }}"
            placeholder="https://example.com/..."
            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-2.5 py-1.5 font-mono text-[12px] focus:border-[#4F46E5] focus:outline-none"
        >
        @error('seo.canonical_url') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="seo-robots" class="block text-[12px] font-medium text-[#52525B]">Robots Directive</label>
        <select
            id="seo-robots"
            name="seo[robots]"
            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] bg-white px-2.5 py-1.5 text-[13px] focus:border-[#4F46E5] focus:outline-none"
        >
            @foreach (['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'] as $directive)
                <option value="{{ $directive }}" @selected($seoRobots === $directive)>{{ $directive }}</option>
            @endforeach
        </select>
        @error('seo.robots') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="seo-og-media" class="block text-[12px] font-medium text-[#52525B]">Open Graph Image Media ID</label>
        <input
            id="seo-og-media"
            type="number"
            min="1"
            name="seo[og_media_id]"
            value="{{ $seoOgMediaId }}"
            placeholder="Optional MediaAsset ID"
            class="mt-1 w-full rounded-[8px] border border-[#E4E4E7] px-2.5 py-1.5 font-mono text-[12px] focus:border-[#4F46E5] focus:outline-none"
        >
        @error('seo.og_media_id') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
