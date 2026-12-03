<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use App\Services\Media\MediaVaultService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
        config()->set('media-library.disk_name', 'public');
    }

    public function test_creates_page_with_ordered_sections_and_syncs_media_usages(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $heroImage = app(MediaVaultService::class)->upload(
            UploadedFile::fake()->image('hero.jpg', 1200, 600),
            $admin,
            ['title' => 'Hero BG']
        );

        $logoImage = app(MediaVaultService::class)->upload(
            UploadedFile::fake()->image('client.png', 200, 100),
            $admin,
            ['title' => 'Client Logo']
        );

        $this->post(route('admin.pages.store'), [
            'title' => 'About Us',
            'slug' => 'about-us',
            'template' => 'about',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
            'sections' => [
                [
                    'type' => 'hero',
                    'title' => 'Main Hero',
                    'is_active' => true,
                    'content' => [
                        'headline' => 'We Build Digital Products',
                        'subheadline' => 'Engineering excellence.',
                        'background_media_id' => $heroImage->id,
                    ],
                ],
                [
                    'type' => 'clients_partners',
                    'title' => 'Our Clients',
                    'is_active' => true,
                    'content' => [
                        'heading' => 'Trusted By',
                        'items' => [
                            ['name' => 'Acme', 'logo_media_id' => $logoImage->id],
                        ],
                    ],
                ],
            ],
        ])->assertRedirect(route('admin.pages.index'));

        $page = Page::query()->where('slug', 'about-us')->firstOrFail();
        $sections = $page->sections()->get();

        $this->assertCount(2, $sections);
        $this->assertSame('hero', $sections[0]->type);
        $this->assertSame(1, $sections[0]->sort_order);
        $this->assertSame('clients_partners', $sections[1]->type);
        $this->assertSame(2, $sections[1]->sort_order);

        $this->assertDatabaseHas('media_usages', [
            'media_asset_id' => $heroImage->id,
            'usable_type' => PageSection::class,
            'usable_id' => $sections[0]->id,
            'field_key' => 'background_media_id',
        ]);

        $this->assertDatabaseHas('media_usages', [
            'media_asset_id' => $logoImage->id,
            'usable_type' => PageSection::class,
            'usable_id' => $sections[1]->id,
            'field_key' => 'items.0.logo_media_id',
        ]);
    }

    public function test_rejects_reserved_slug_and_circular_parent_reference(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        // Reserved slug rejected
        $this->post(route('admin.pages.store'), [
            'title' => 'Admin Portal',
            'slug' => 'admin',
            'template' => 'default',
            'status' => ContentStatus::Draft->value,
        ])->assertSessionHasErrors('slug');

        $parent = Page::factory()->create(['slug' => 'company']);
        $child = Page::factory()->create(['slug' => 'team', 'parent_id' => $parent->id]);

        // Circular parent rejected
        $this->put(route('admin.pages.update', $parent), [
            'title' => $parent->title,
            'slug' => $parent->slug,
            'template' => 'default',
            'status' => ContentStatus::Draft->value,
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_setting_new_homepage_unsets_previous_homepage_atomically(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $oldHome = Page::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now(),
            'is_homepage' => true,
        ]);

        $newHome = Page::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now(),
            'is_homepage' => false,
        ]);

        $this->put(route('admin.pages.update', $newHome), [
            'title' => $newHome->title,
            'slug' => $newHome->slug,
            'template' => 'home',
            'status' => ContentStatus::Published->value,
            'is_homepage' => true,
        ])->assertRedirect(route('admin.pages.index'));

        $this->assertFalse((bool) $oldHome->fresh()?->is_homepage);
        $this->assertTrue((bool) $newHome->fresh()?->is_homepage);
    }

    public function test_cannot_set_draft_page_as_homepage_or_delete_active_homepage(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        // Draft as homepage rejected
        $this->post(route('admin.pages.store'), [
            'title' => 'Draft Home',
            'slug' => 'draft-home',
            'template' => 'home',
            'status' => ContentStatus::Draft->value,
            'is_homepage' => true,
        ])->assertSessionHasErrors('is_homepage');

        // Deleting active homepage rejected
        $home = Page::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now(),
            'is_homepage' => true,
        ]);

        $this->from(route('admin.pages.index'))
            ->delete(route('admin.pages.destroy', $home))
            ->assertRedirect(route('admin.pages.index'))
            ->assertSessionHasErrors('page');

        $this->assertDatabaseHas('pages', ['id' => $home->id, 'deleted_at' => null]);
    }

    public function test_rejects_unregistered_section_type_payload(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $this->post(route('admin.pages.store'), [
            'title' => 'Bad Sections Page',
            'slug' => 'bad-sections',
            'template' => 'default',
            'status' => ContentStatus::Draft->value,
            'sections' => [
                [
                    'type' => '../../etc/passwd',
                    'content' => ['headline' => 'Hacked'],
                ],
            ],
        ])->assertSessionHasErrors('sections.0.type');
    }

    public function test_generates_temporary_signed_preview_url_for_draft_page(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $draft = Page::factory()->create(['status' => ContentStatus::Draft]);

        $response = $this->postJson(route('admin.pages.preview-link', $draft))
            ->assertOk()
            ->assertJsonStructure(['preview_url', 'expires_at']);

        $url = (string) $response->json('preview_url');
        $this->assertStringContainsString('/preview/pages/'.$draft->id, $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);
    }

    public function test_editor_without_publish_permission_cannot_publish_or_delete_page(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');
        $this->actingAs($editor);

        $this->post(route('admin.pages.store'), [
            'title' => 'Unauthorized Publish',
            'slug' => 'unauth-publish',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
        ])->assertForbidden();

        $page = Page::factory()->create(['status' => ContentStatus::Draft]);

        $this->delete(route('admin.pages.destroy', $page))
            ->assertForbidden();
    }
}
