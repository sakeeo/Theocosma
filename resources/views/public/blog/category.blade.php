<x-layouts.public :title="$category->name . ' — Blog'">
    <x-public.breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('public.home')],
        ['label' => 'Blog', 'url' => route('public.blog.index')],
        ['label' => $category->name],
    ]" />

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-950">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="mt-2 max-w-2xl text-sm text-zinc-600">{{ $category->description }}</p>
            @endif
        </div>

        @if ($categories->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('public.blog.index') }}" class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100">
                    All
                </a>
                @foreach ($categories as $cat)
                    <a
                        href="{{ route('public.blog.category', $cat) }}"
                        class="rounded-full px-3 py-1 text-xs font-medium {{ $cat->id === $category->id ? 'bg-zinc-950 text-white' : 'border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-100' }}"
                    >
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($posts->isEmpty())
            <div class="mt-12 rounded-xl border border-zinc-200 bg-zinc-50 p-10 text-center text-sm text-zinc-600">
                No articles in this category yet.
            </div>
        @else
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @php
                        $thumbUrl = $post->featuredMedia ? $post->featuredMedia->url('medium') : '';
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white">
                        @if ($thumbUrl !== '')
                            <a href="{{ route('public.blog.show', $post) }}">
                                <img
                                    src="{{ $thumbUrl }}"
                                    alt="{{ $post->featuredMedia->alt_text ?: $post->title }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-44 w-full object-cover"
                                >
                            </a>
                        @endif
                        <div class="flex flex-1 flex-col p-5">
                            <h2 class="text-base font-semibold text-zinc-950">
                                <a href="{{ route('public.blog.show', $post) }}" class="hover:text-indigo-600">
                                    {{ $post->title }}
                                </a>
                            </h2>
                            @if ($post->excerpt)
                                <p class="mt-2 flex-1 text-sm leading-relaxed text-zinc-600">{{ $post->excerpt }}</p>
                            @endif
                            <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 text-xs text-zinc-500">
                                <span>{{ $post->author?->name ?? 'Editorial' }}</span>
                                <time>{{ $post->published_at?->format('M j, Y') }}</time>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10">
                {{ $posts->links() }}
            </div>
        @endif
    </section>
</x-layouts.public>
