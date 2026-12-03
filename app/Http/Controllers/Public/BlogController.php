<?php

namespace App\Http\Controllers\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Services\Seo\StructuredDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function __construct(
        private readonly StructuredDataService $structuredData,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $posts = Post::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,name', 'featuredMedia.media'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('public.blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    public function category(Category $category): View
    {
        $categoryIds = $category->descendantsAndSelf()->pluck('id');

        $posts = Post::query()
            ->published()
            ->whereIn('category_id', $categoryIds)
            ->with(['category:id,name,slug', 'author:id,name', 'featuredMedia.media'])
            ->latest('published_at')
            ->paginate(9);

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return view('public.blog.category', [
            'category' => $category,
            'posts' => $posts,
            'categories' => $categories,
        ]);
    }

    public function show(Post $post): View
    {
        $isPublished = $post->status === ContentStatus::Published
            && ($post->published_at === null || $post->published_at->isPast());

        if (! $isPublished) {
            abort(404);
        }

        $post->load(['category:id,name,slug', 'author:id,name', 'featuredMedia.media', 'seo']);

        $relatedPosts = Post::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->when($post->category_id !== null, fn ($q) => $q->where('category_id', $post->category_id))
            ->with(['category:id,name,slug', 'featuredMedia.media'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('public.blog.show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
            'jsonLdScripts' => $this->structuredData->forPost($post),
        ]);
    }
}
