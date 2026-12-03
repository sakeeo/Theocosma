<x-layouts.public :title="$page->title" :seoModel="$page" :jsonLdScripts="$jsonLdScripts ?? []" :isPreview="$isPreview ?? false">
    <x-public.breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('public.home')],
        ['label' => $page->title],
    ]" />

    @include('public.pages._sections')
</x-layouts.public>
