<?php

namespace App\Services\Navigation;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MenuCacheService
{
    public const string CACHE_KEY_PREFIX = 'cms.menu.';

    /**
     * @return Collection<int, MenuItem>
     */
    public function getTree(string $location): Collection
    {
        /** @var Collection<int, MenuItem> $tree */
        $tree = Cache::rememberForever(self::CACHE_KEY_PREFIX.$location, function () use ($location): Collection {
            if (! Schema::hasTable('menus') || ! Schema::hasTable('menu_items')) {
                return collect();
            }

            $menu = Menu::query()->where('location', $location)->first();
            if ($menu === null) {
                return collect();
            }

            return MenuItem::treeOf(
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
        });

        return $tree;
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
}
