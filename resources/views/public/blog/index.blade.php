<x-layouts.public title="Blog">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-zinc-950">Blog &amp; Insights</h1>
                <p class="mt-2 text-sm text-zinc-600">Latest articles, updates, and industry insights.</p>
            </div>

            <form method="GET" action="{{ route('public.blog.index') }}" class="flex w-full max-w-xs gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search articles..."
                    class="w-full rounded-lg border border-zinc-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none"
                >
                <button type="submit" class="rounded-lg bg-zinc-950 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-zinc-800">
                    Search
                </button>
            </form>
        </div>

        @if ($categories->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('public.blog.index') }}" class="rounded-full bg-zinc-950 px-3 py-1 text-xs font-medium text-white">
                    All
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ route('public.blog.category', $cat) }}" class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($posts->isEmpty())
            <div class="mt-12 rounded-xl border border-zinc-200 bg-zinc-50 p-10 text-center text-sm text-zinc-600">
                No articles published yet.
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
                            @if ($post->category)
                                <a href="{{ route('public.blog.category', $post->category) }}" class="text-xs font-semibold text-indigo-600">
                                    {{ $post->category->name }}
                                </a>
                            @endif
                            <h2 class="mt-1.5 text-base font-semibold text-zinc-950">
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
