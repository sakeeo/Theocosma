<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\PostService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PostController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PostService $postService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Post::class);

        $posts = QueryBuilder::for(Post::query()->with(['category', 'author', 'featuredMedia.media']))
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('category_id'),
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $term = trim((string) $value);
                    if ($term === '') {
                        return;
                    }

                    $query->where(function (Builder $sub) use ($term): void {
                        $sub->where('title', 'like', '%'.$term.'%')
                            ->orWhere('slug', 'like', '%'.$term.'%')
                            ->orWhere('excerpt', 'like', '%'.$term.'%');
                    });
                }),
            )
            ->allowedSorts('title', 'published_at', 'updated_at', 'created_at')
            ->defaultSort('-updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'categories' => Category::query()->orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Post::class);

        return view('admin.posts.form', [
            'post' => new Post(['status' => ContentStatus::Draft]),
            'categories' => Category::query()->orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->postService->save($request->validated(), $user);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Post created successfully.');
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return view('admin.posts.form', [
            'post' => $post,
            'categories' => Category::query()->orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->postService->save($request->validated(), $user, $post);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Post updated successfully.');
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        /** @var User $user */
        $user = $request->user();

        $this->postService->delete($post, $user);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', 'Post deleted.');
    }
}
