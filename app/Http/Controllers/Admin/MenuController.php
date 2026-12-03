<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MenuTarget;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMenuItemsRequest;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Services\Navigation\MenuCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuCacheService $menuCacheService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Menu::class);

        foreach (Menu::DEFAULT_LOCATIONS as $location => $name) {
            Menu::query()->firstOrCreate(
                ['location' => $location],
                ['name' => $name]
            );
        }

        $menus = Menu::query()
            ->withCount('items')
            ->orderBy('id')
            ->get();

        return view('admin.menus.index', [
            'menus' => $menus,
        ]);
    }

    public function edit(Menu $menu): View
    {
        Gate::authorize('update', $menu);

        $tree = MenuItem::treeOf(
            fn ($query) => $query
                ->where('menu_id', $menu->id)
                ->whereNull('parent_id')
        )
            ->where('menu_id', $menu->id)
            ->with('page:id,title,slug,is_homepage')
            ->orderBy('sort_order')
            ->get()
            ->toTree();

        $pages = Page::query()
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'is_homepage', 'status']);

        $initialItems = $this->serializeTree($tree);

        return view('admin.menus.edit', [
            'menu' => $menu,
            'pages' => $pages,
            'initialItems' => $initialItems,
        ]);
    }

    public function update(UpdateMenuItemsRequest $request, Menu $menu): RedirectResponse
    {
        Gate::authorize('update', $menu);

        $validated = $request->validated();
        $items = $request->input('items', []);

        DB::transaction(function () use ($request, $menu, $validated, $items): void {
            if (isset($validated['name'])) {
                $menu->update(['name' => (string) $validated['name']]);
            }

            $menu->items()->delete();

            if (is_array($items)) {
                $this->persistItems($menu, $items, null);
            }

            activity('menus')
                ->causedBy($request->user())
                ->performedOn($menu)
                ->withProperties(['location' => $menu->location])
                ->log('updated');
        });

        $this->menuCacheService->flush($menu->location);

        return redirect()
            ->route('admin.menus.edit', $menu)
            ->with('status', 'Navigation menu updated.');
    }

    /**
     * @param  array<int|string, mixed>  $items
     */
    private function persistItems(Menu $menu, array $items, ?int $parentId): void
    {
        $order = 1;

        foreach (array_values($items) as $raw) {
            if (! is_array($raw)) {
                continue;
            }

            $pageId = isset($raw['page_id']) && $raw['page_id'] !== '' && is_numeric($raw['page_id'])
                ? (int) $raw['page_id']
                : null;

            $url = $pageId === null && isset($raw['url']) && trim((string) $raw['url']) !== ''
                ? trim((string) $raw['url'])
                : null;

            $item = $menu->items()->create([
                'parent_id' => $parentId,
                'page_id' => $pageId,
                'label' => trim((string) ($raw['label'] ?? '')),
                'url' => $url,
                'target' => (string) ($raw['target'] ?? MenuTarget::Self->value),
                'sort_order' => $order,
                'is_active' => (bool) ($raw['is_active'] ?? true),
            ]);

            if (isset($raw['children']) && is_array($raw['children']) && count($raw['children']) > 0) {
                $this->persistItems($menu, $raw['children'], $item->id);
            }

            $order++;
        }
    }

    /**
     * @param  iterable<int, MenuItem>  $items
     * @return list<array<string, mixed>>
     */
    private function serializeTree(iterable $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $children = $item->relationLoaded('children') ? $item->children : [];
            $result[] = [
                'uid' => 'item_'.$item->id,
                'label' => $item->label,
                'link_type' => $item->page_id !== null ? 'page' : 'url',
                'page_id' => $item->page_id,
                'url' => $item->url ?? '',
                'target' => $item->target->value,
                'is_active' => $item->is_active,
                'children' => $this->serializeTree($children),
            ];
        }

        return $result;
    }
}
