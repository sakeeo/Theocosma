<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Services\Media\MediaVaultService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryAndPostCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
        config()->set('media-library.disk_name', 'public');
    }

    public function test_can_create_nested_category_with_auto_unique_slug_and_rejects_circular_parent(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $this->post(route('admin.categories.store'), [
            'name' => 'Engineering',
            'description' => 'Tech articles',
        ])->assertRedirect(route('admin.categories.index'));

        $parent = Category::query()->where('name', 'Engineering')->firstOrFail();
        $this->assertSame('engineering', $parent->slug);

        // Duplicate name gets unique slug
        $this->post(route('admin.categories.store'), [
            'name' => 'Engineering',
            'parent_id' => $parent->id,
        ])->assertRedirect(route('admin.categories.index'));

        $child = Category::query()->where('parent_id', $parent->id)->firstOrFail();
        $this->assertNotSame($parent->slug, $child->slug);

        // Self-parent rejected
        $this->put(route('admin.categories.update', $parent), [
            'name' => 'Engineering',
            'parent_id' => $parent->id,
        ])->assertSessionHasErrors('parent_id');

        // Circular parent (parent -> child) rejected
        $this->put(route('admin.categories.update', $parent), [
            'name' => 'Engineering',
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_deleting_category_nullifies_posts_category_id_with_notice(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $category = Category::factory()->create(['name' => 'News']);
        $post = Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $admin->id,
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertNull($post->fresh()?->category_id);
    }

    public function test_post_creation_sanitizes_xss_syncs_featured_media_usage_and_generates_slug(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $category = Category::factory()->create(['name' => 'Insights']);
        $asset = app(MediaVaultService::class)->upload(
            UploadedFile::fake()->image('cover.jpg', 1200, 630),
            $admin,
            ['title' => 'Cover Image']
        );

        $this->post(route('admin.posts.store'), [
            'title' => 'Launching Our New Platform',
            'category_id' => $category->id,
            'featured_media_id' => $asset->id,
            'excerpt' => 'Short summary of the launch.',
            'content' => '<h2>Launch</h2><p>Welcome!</p><script>alert(1)</script><img src="https://example.com/x.jpg" onerror="alert(1)"><a href="https://example.com" target="_blank">Read</a>',
            'status' => ContentStatus::Published->value,
        ])->assertRedirect(route('admin.posts.index'));

        $post = Post::query()->where('title', 'Launching Our New Platform')->firstOrFail();

        $this->assertSame('launching-our-new-platform', $post->slug);
        $this->assertSame(ContentStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertStringNotContainsString('<script', (string) $post->content);
        $this->assertStringNotContainsString('onerror', (string) $post->content);
        $this->assertStringContainsString('noopener', (string) $post->content);

        $this->assertDatabaseHas('media_usages', [
            'media_asset_id' => $asset->id,
            'usable_type' => Post::class,
            'usable_id' => $post->id,
            'field_key' => 'featured_media_id',
        ]);
    }

    public function test_editor_without_publish_permission_cannot_publish_or_delete_post(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');
        $this->actingAs($editor);

        $this->post(route('admin.posts.store'), [
            'title' => 'Unauthorized Publish Attempt',
            'content' => '<p>Body</p>',
            'status' => ContentStatus::Published->value,
        ])->assertForbidden();

        $post = Post::factory()->create([
            'author_id' => $editor->id,
            'status' => ContentStatus::Draft,
        ]);

        $this->delete(route('admin.posts.destroy', $post))
            ->assertForbidden();
    }

    public function test_admin_posts_index_filters_by_status_category_and_search_via_query_builder(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $catA = Category::factory()->create(['name' => 'Tech']);
        $catB = Category::factory()->create(['name' => 'Culture']);

        Post::factory()->create([
            'title' => 'Laravel Architecture Deep Dive',
            'category_id' => $catA->id,
            'author_id' => $admin->id,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        Post::factory()->create([
            'title' => 'Team Retreat Draft',
            'category_id' => $catB->id,
            'author_id' => $admin->id,
            'status' => ContentStatus::Draft,
        ]);

        $this->get(route('admin.posts.index', [
            'filter' => [
                'status' => ContentStatus::Published->value,
                'category_id' => $catA->id,
                'search' => 'Laravel',
            ],
        ]))
            ->assertOk()
            ->assertSee('Laravel Architecture Deep Dive')
            ->assertDontSee('Team Retreat Draft');
    }
}
