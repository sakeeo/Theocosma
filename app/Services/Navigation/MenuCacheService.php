<?php

namespace App\Services\Navigation;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MenuCacheService
{
    public const string CACHE_KEY_PREFIX = 'cms.menu.';

    /** @var list<string> */
    private const array REQUIRED_NODE_KEYS = [
        'id',
        'menu_id',
        'parent_id',
        'page_id',
        'label',
        'url',
        'target',
        'sort_order',
        'is_active',
        'page',
        'children',
    ];

    /** @var list<string> */
    private const array REQUIRED_PAGE_KEYS = [
        'id',
        'slug',
        'is_homepage',
        'status',
    ];

    /**
     * @return Collection<int, MenuItem>
     */
    public function getTree(string $location): Collection
    {
        $key = self::CACHE_KEY_PREFIX.$location;
        $cached = Cache::get($key);

        if (! $this->isValidTreePayload($cached)) {
            $cached = $this->buildTreeArray($location);
            Cache::forever($key, $cached);
        }

        /** @var array<int, array<string, mixed>> $cached */
        return $this->hydrateTree($cached);
    }

    public function flush(?string $location = null): void
    {
        if ($location !== null) {
            Cache::forget(self::CACHE_KEY_PREFIX.$location);

            return;
        }

        $locations = array_keys(Menu::DEFAULT_LOCATIONS);

        if (Schema::hasTable('menus')) {
            /** @var list<string> $dbLocations */
            $dbLocations = Menu::query()->pluck('location')->all();
            $locations = array_values(array_unique([...$locations, ...$dbLocations]));
        }

        foreach ($locations as $loc) {
            Cache::forget(self::CACHE_KEY_PREFIX.$loc);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTreeArray(string $location): array
    {
        if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_items')) {
            return [];
        }

        $menu = Menu::query()->where('location', $location)->first();
        if ($menu === null) {
            return [];
        }

        /** @var Collection<int, MenuItem> $tree */
        $tree = MenuItem::treeOf(
            fn ($query) => $query
                ->where('menu_id', $menu->id)
                ->whereNull('parent_id')
                ->where('is_active', true)
        )
            ->where('menu_id', $menu->id)
            ->where('is_active', true)
            ->with('page:id,slug,is_homepage,status')
            ->orderBy('sort_order')
            ->get()
            ->toTree();

        return $this->serializeTree($tree);
    }

    /**
     * @param  Collection<int, MenuItem>  $items
     * @return list<array<string, mixed>>
     */
    private function serializeTree(Collection $items): array
    {
        return $items->map(function (MenuItem $item): array {
            $children = $item->relationLoaded('children')
                ? $this->serializeTree($item->children)
                : [];

            $page = ($item->relationLoaded('page') && $item->page !== null)
                ? [
                    'id' => $item->page->id,
                    'slug' => $item->page->slug,
                    'is_homepage' => (bool) $item->page->is_homepage,
                    'status' => $item->page->status->value,
                ]
                : null;

            return [
                'id' => $item->id,
                'menu_id' => $item->menu_id,
                'parent_id' => $item->parent_id,
                'page_id' => $item->page_id,
                'label' => $item->label,
                'url' => $item->url,
                'target' => $item->target->value,
                'sort_order' => $item->sort_order,
                'is_active' => $item->is_active,
                'page' => $page,
                'children' => $children,
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return Collection<int, MenuItem>
     */
    private function hydrateTree(array $nodes): Collection
    {
        return collect($nodes)->map(function (array $node): MenuItem {
            $item = new MenuItem;
            $item->setRawAttributes([
                'id' => $node['id'],
                'menu_id' => $node['menu_id'],
                'parent_id' => $node['parent_id'],
                'page_id' => $node['page_id'],
                'label' => $node['label'],
                'url' => $node['url'],
                'target' => $node['target'],
                'sort_order' => $node['sort_order'],
                'is_active' => $node['is_active'],
            ], true);
            $item->exists = true;

            if (is_array($node['page'] ?? null)) {
                $page = new Page;
                $page->setRawAttributes([
                    'id' => $node['page']['id'],
                    'slug' => $node['page']['slug'],
                    'is_homepage' => $node['page']['is_homepage'],
                    'status' => $node['page']['status'],
                ], true);
                $page->exists = true;
                $item->setRelation('page', $page);
            } else {
                $item->setRelation('page', null);
            }

            /** @var array<int, array<string, mixed>> $childrenData */
            $childrenData = is_array($node['children'] ?? null) ? $node['children'] : [];
            $item->setRelation('children', $this->hydrateTree($childrenData));

            return $item;
        })->values();
    }

    private function isValidTreePayload(mixed $payload): bool
    {
        if (! is_array($payload)) {
            return false;
        }

        foreach ($payload as $node) {
            if (! is_array($node)) {
                return false;
            }

            foreach (self::REQUIRED_NODE_KEYS as $requiredKey) {
                if (! array_key_exists($requiredKey, $node)) {
                    return false;
                }
            }

            if ($node['page'] !== null) {
                if (! is_array($node['page'])) {
                    return false;
                }

                foreach (self::REQUIRED_PAGE_KEYS as $requiredPageKey) {
                    if (! array_key_exists($requiredPageKey, $node['page'])) {
                        return false;
                    }
                }
            }

            if (! $this->isValidTreePayload($node['children'])) {
                return false;
            }
        }

        return true;
    }
}
