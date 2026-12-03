<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->with('parent')
            ->withCount('posts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(25);

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('admin.categories.form', [
            'category' => new Category,
            'parents' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = Category::query()->create([
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
            $category->update(['slug' => trim((string) $data['slug'])]);
        }

        activity('categories')
            ->causedBy($request->user())
            ->performedOn($category)
            ->log('created');

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        $excludedIds = $category->descendantsAndSelf()->pluck('id')->all();

        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::query()
                ->whereNotIn('id', $excludedIds)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
            $payload['slug'] = trim((string) $data['slug']);
        }

        $category->update($payload);

        activity('categories')
            ->causedBy($request->user())
            ->performedOn($category)
            ->log('updated');

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $affectedPostsCount = 0;

        DB::transaction(function () use ($category, &$affectedPostsCount): void {
            $affectedPostsCount = $category->posts()->count();
            $category->posts()->update(['category_id' => null]);
            $category->delete();
        });

        $message = $affectedPostsCount > 0
            ? sprintf('Category deleted. %d post(s) were unassigned from this category.', $affectedPostsCount)
            : 'Category deleted.';

        return redirect()
            ->route('admin.categories.index')
            ->with('status', $message);
    }
}
