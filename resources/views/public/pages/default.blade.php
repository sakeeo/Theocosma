<x-layouts.public :title="$page->title" :seoModel="$page" :jsonLdScripts="$jsonLdScripts ?? []" :isPreview="$isPreview ?? false">
    <x-public.breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('public.home')],
        ['label' => $page->title],
    ]" />

    @if (count($resolvedSections) > 0)
        @include('public.pages._sections')
    @else
        <section class="mx-auto max-w-4xl px-4 py-16 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-950">{{ $page->title }}</h1>
        </section>
    @endif
</x-layouts.public>
