<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePageRequest;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Models\Page;
use App\Models\User;
use App\Services\Pages\PageEditorService;
use App\Support\PageSectionRegistry;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly PageEditorService $pageEditorService,
        private readonly PageSectionRegistry $registry,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Page::class);

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $pages = Page::query()
            ->with(['parent', 'updater'])
            ->withCount('sections')
            ->when($status !== '' && in_array($status, array_column(ContentStatus::cases(), 'value'), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('is_homepage')
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.pages.index', [
            'pages' => $pages,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'all' => Page::query()->count(),
                'published' => Page::query()->where('status', ContentStatus::Published)->count(),
                'draft' => Page::query()->where('status', ContentStatus::Draft)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Page::class);

        return view('admin.pages.form', [
            'page' => new Page(['status' => ContentStatus::Draft, 'template' => 'default']),
            'parents' => Page::query()->orderBy('title')->get(),
            'templates' => Page::TEMPLATES,
            'statuses' => ContentStatus::cases(),
            'sectionTypes' => $this->registry->all(),
            'initialSections' => old('sections', []),
        ]);
    }

    public function store(StorePageRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->pageEditorService->save($request->validated(), $user);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', 'Page created successfully.');
    }

    public function edit(Page $page): View
    {
        $this->authorize('update', $page);

        $page->load('sections');
        $excludedIds = $page->descendantsAndSelf()->pluck('id')->all();

        $defaultSections = $page->sections->map(static fn ($section): array => [
            'id' => $section->id,
            'type' => $section->type,
            'title' => $section->title,
            'is_active' => (bool) $section->is_active,
            'content' => $section->content,
        ])->values()->all();

        return view('admin.pages.form', [
            'page' => $page,
            'parents' => Page::query()->whereNotIn('id', $excludedIds)->orderBy('title')->get(),
            'templates' => Page::TEMPLATES,
            'statuses' => ContentStatus::cases(),
            'sectionTypes' => $this->registry->all(),
            'initialSections' => old('sections', $defaultSections),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->pageEditorService->save($request->validated(), $user, $page);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', 'Page updated successfully.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);

        /** @var User $user */
        $user = $request->user();

        $this->pageEditorService->delete($page, $user);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', 'Page deleted.');
    }

    public function previewLink(Page $page): JsonResponse
    {
        $this->authorize('view', $page);

        return response()->json($this->pageEditorService->generatePreviewUrl($page));
    }
}
