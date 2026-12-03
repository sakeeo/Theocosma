<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\MenuTarget;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use App\Services\Navigation\MenuCacheService;
use App\Services\Pages\PageEditorService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NavigationMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_manage_nested_menu_items_up_to_3_levels_and_reorder_them(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $home = Page::factory()->published()->homepage()->create(['title' => 'Home', 'slug' => 'home']);
        $about = Page::factory()->published()->create(['title' => 'About', 'slug' => 'about']);

        $menu = Menu::query()->create([
            'name' => 'Header Navigation',
            'location' => 'header',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.menus.update', $menu), [
            'items' => [
                [
                    'label' => 'Home',
                    'page_id' => $home->id,
                    'url' => null,
                    'target' => MenuTarget::Self->value,
                    'is_active' => true,
                    'children' => [],
                ],
                [
                    'label' => 'Company',
                    'page_id' => null,
                    'url' => '/company',
                    'target' => MenuTarget::Self->value,
                    'is_active' => true,
                    'children' => [
                        [
                            'label' => 'About Us',
                            'page_id' => $about->id,
                            'url' => null,
                            'target' => MenuTarget::Self->value,
                            'is_active' => true,
                            'children' => [
                                [
                                    'label' => 'External Press',
                                    'page_id' => null,
                                    'url' => 'https://example.com/press',
                                    'target' => MenuTarget::Blank->value,
                                    'is_active' => true,
                                    'children' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.menus.edit', $menu));
        $response->assertSessionHasNoErrors();

        $tree = app(MenuCacheService::class)->getTree('header');

        $this->assertCount(2, $tree);
        $this->assertSame('Home', $tree[0]->label);
        $this->assertSame('/', $tree[0]->resolvedUrl());
        $this->assertSame('Company', $tree[1]->label);
        $this->assertCount(1, $tree[1]->children);
        $this->assertSame('About Us', $tree[1]->children[0]->label);
        $this->assertSame('/about', $tree[1]->children[0]->resolvedUrl());
        $this->assertCount(1, $tree[1]->children[0]->children);
        $this->assertSame('https://example.com/press', $tree[1]->children[0]->children[0]->resolvedUrl());

        // Reject 4th nesting level
        $tooDeep = $this->actingAs($admin)->put(route('admin.menus.update', $menu), [
            'items' => [
                [
                    'label' => 'L1',
                    'url' => '/l1',
                    'children' => [
                        [
                            'label' => 'L2',
                            'url' => '/l2',
                            'children' => [
                                [
                                    'label' => 'L3',
                                    'url' => '/l3',
                                    'children' => [
                                        [
                                            'label' => 'L4',
                                            'url' => '/l4',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $tooDeep->assertSessionHasErrors('items.0.children.0.children.0.children');
    }

    public function test_rejects_unsafe_url_schemes_like_javascript_or_data(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $menu = Menu::query()->create([
            'name' => 'Header Navigation',
            'location' => 'header',
        ]);

        foreach (['javascript:alert(1)', 'JAVASCRIPT:void(0)', 'data:text/html,<script>alert(1)</script>'] as $unsafeUrl) {
            $response = $this->actingAs($admin)->put(route('admin.menus.update', $menu), [
                'items' => [
                    [
                        'label' => 'Malicious',
                        'url' => $unsafeUrl,
                        'target' => '_self',
                        'is_active' => true,
                    ],
                ],
            ]);

            $response->assertSessionHasErrors('items.0.url');
        }

        $this->assertDatabaseCount('menu_items', 0);
    }

    public function test_updating_linked_page_slug_invalidates_menu_cache_and_updates_resolved_url(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $page = Page::factory()->published()->create(['title' => 'Services', 'slug' => 'services']);
        $menu = Menu::query()->create(['name' => 'Header', 'location' => 'header']);
        $menu->items()->create([
            'label' => 'Our Services',
            'page_id' => $page->id,
            'target' => MenuTarget::Self->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cacheService = app(MenuCacheService::class);
        $initialTree = $cacheService->getTree('header');
        $this->assertSame('/services', $initialTree[0]->resolvedUrl());
        $this->assertTrue(Cache::has('cms.menu.header'));

        app(PageEditorService::class)->save([
            'title' => 'Solutions',
            'slug' => 'solutions',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
        ], $admin, $page);

        $this->assertFalse(Cache::has('cms.menu.header'));

        $updatedTree = $cacheService->getTree('header');
        $this->assertSame('/solutions', $updatedTree[0]->resolvedUrl());
    }

    public function test_editor_gets_403_on_menu_management(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $menu = Menu::query()->create(['name' => 'Header', 'location' => 'header']);

        $this->actingAs($editor)->get(route('admin.menus.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.menus.edit', $menu))->assertForbidden();
        $this->actingAs($editor)->put(route('admin.menus.update', $menu), ['items' => []])->assertForbidden();
    }

    public function test_menu_cache_works_with_database_store_and_serializable_classes_disabled(): void
    {
        config()->set('cache.default', 'database');
        config()->set('cache.serializable_classes', false);
        Cache::setDefaultDriver('database');

        $page = Page::factory()->published()->create(['title' => 'About', 'slug' => 'about']);
        $menu = Menu::query()->create(['name' => 'Header', 'location' => 'header']);
        $menu->items()->create([
            'label' => 'About Us',
            'page_id' => $page->id,
            'target' => MenuTarget::Self->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $service = app(MenuCacheService::class);
        $service->flush('header');

        // First call populates database cache; second call unserializes from database cache
        $first = $service->getTree('header');
        $second = $service->getTree('header');

        $this->assertCount(1, $first);
        $this->assertCount(1, $second);
        $this->assertSame('/about', $second[0]->resolvedUrl());
        $this->assertSame('About Us', $second[0]->label);
    }

    public function test_stale_legacy_menu_cache_payload_is_rebuilt_automatically(): void
    {
        $page = Page::factory()->published()->create(['title' => 'About', 'slug' => 'about']);
        $menu = Menu::query()->create(['name' => 'Header', 'location' => 'header']);
        $menu->items()->create([
            'label' => 'About Us',
            'page_id' => $page->id,
            'target' => MenuTarget::Self->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Cache::forever('cms.menu.header', [
            [
                'id' => 1,
                'label' => 'Home',
                'url' => '/',
                'target' => '_self',
                'children' => [],
            ],
        ]);

        $tree = app(MenuCacheService::class)->getTree('header');

        $this->assertCount(1, $tree);
        $this->assertSame('About Us', $tree[0]->label);
        $this->assertSame('/about', $tree[0]->resolvedUrl());

        $cached = Cache::get('cms.menu.header');
        $this->assertIsArray($cached);
        $this->assertArrayHasKey('menu_id', $cached[0]);
    }
}
