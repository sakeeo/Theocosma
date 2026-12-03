<x-layouts.public :title="$page?->title" :seoModel="$page" :jsonLdScripts="$jsonLdScripts ?? []" :isPreview="$isPreview ?? false">
    @if ($page !== null && count($resolvedSections) > 0)
        @include('public.pages._sections')
    @else
        <section class="mx-auto max-w-4xl px-4 py-24 text-center sm:px-6 lg:px-8">
            <h1 class="text-4xl font-bold tracking-tight text-zinc-950">
                {{ app(\App\Settings\GeneralSettings::class)->site_name ?: config('app.name') }}
            </h1>
            <p class="mt-4 text-base text-zinc-600">
                {{ app(\App\Settings\GeneralSettings::class)->site_tagline ?: config('app.tagline', 'Yoursite under control') }}
            </p>
        </section>
    @endif
</x-layouts.public>
