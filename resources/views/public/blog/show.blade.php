<x-layouts.public :title="$post->title" :description="$post->excerpt" :seoModel="$post" :jsonLdScripts="$jsonLdScripts ?? []">
    <x-public.breadcrumbs :items="array_values(array_filter([
        ['label' => 'Home', 'url' => route('public.home')],
        ['label' => 'Blog', 'url' => route('public.blog.index')],
        $post->category ? ['label' => $post->category->name, 'url' => route('public.blog.category', $post->category)] : null,
        ['label' => $post->title],
    ]))" />

    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="space-y-4">
            @if ($post->category)
                <a href="{{ route('public.blog.category', $post->category) }}" class="inline-block text-xs font-semibold tracking-wider text-indigo-600 uppercase">
                    {{ $post->category->name }}
                </a>
            @endif
            <h1 class="text-3xl font-bold tracking-tight text-zinc-950 sm:text-4xl">{{ $post->title }}</h1>
            <div class="flex items-center gap-3 text-xs text-zinc-500">
                <span>By {{ $post->author?->name ?? 'Editorial' }}</span>
                <span>&middot;</span>
                <time>{{ $post->published_at?->format('F j, Y') }}</time>
            </div>
        </header>

        @php
            $featuredUrl = $post->featuredMedia ? $post->featuredMedia->url('large') : '';
        @endphp
        @if ($featuredUrl !== '')
            <div class="mt-8 overflow-hidden rounded-2xl border border-zinc-200">
                <img
                    src="{{ $featuredUrl }}"
                    alt="{{ $post->featuredMedia->alt_text ?: $post->title }}"
                    @if ($post->featuredMedia->width) width="{{ $post->featuredMedia->width }}" @endif
                    @if ($post->featuredMedia->height) height="{{ $post->featuredMedia->height }}" @endif
                    loading="eager"
                    fetchpriority="high"
                    class="w-full object-cover"
                >
            </div>
        @endif

        <div class="prose-editorial mt-8 text-base">
            {!! $post->content !!}
        </div>
    </article>

    @if ($relatedPosts->isNotEmpty())
        <section class="border-t border-zinc-200 bg-zinc-50 py-12">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-lg font-semibold text-zinc-950">Related Articles</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($relatedPosts as $related)
                        <article class="rounded-xl border border-zinc-200 bg-white p-5">
                            <h3 class="text-sm font-semibold text-zinc-950">
                                <a href="{{ route('public.blog.show', $related) }}" class="hover:text-indigo-600">
                                    {{ $related->title }}
                                </a>
                            </h3>
                            @if ($related->excerpt)
                                <p class="mt-2 text-xs leading-relaxed text-zinc-600">{{ $related->excerpt }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
