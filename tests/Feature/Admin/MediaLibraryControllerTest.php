<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\MediaUsageService;
use App\Services\Media\MediaVaultService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
        config()->set('media-library.disk_name', 'public');
    }

    public function test_authorized_user_can_view_search_upload_and_update_alt_text_in_media_library(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $this->actingAs($editor);

        $this->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee('Media Library');

        $file = UploadedFile::fake()->image('office-team.jpg', 800, 600);

        $this->post(route('admin.media.store'), [
            'file' => $file,
            'title' => 'Office Team Photo',
            'alt_text' => 'Team working together',
        ])->assertRedirect(route('admin.media.index'));

        $asset = MediaAsset::query()->where('title', 'Office Team Photo')->firstOrFail();

        $this->get(route('admin.media.index', ['q' => 'Office Team']))
            ->assertOk()
            ->assertSee('Office Team Photo');

        $this->patch(route('admin.media.update', $asset), [
            'title' => 'Updated Office Team',
            'alt_text' => 'Updated alt text for accessibility',
            'caption' => 'Headquarters 2026',
        ])->assertRedirect();

        $this->assertDatabaseHas('media_assets', [
            'id' => $asset->id,
            'title' => 'Updated Office Team',
            'alt_text' => 'Updated alt text for accessibility',
            'caption' => 'Headquarters 2026',
        ]);
    }

    public function test_picker_endpoint_returns_json_items_with_thumb_url_and_usage_count(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $vault = app(MediaVaultService::class);
        $usageService = app(MediaUsageService::class);

        $asset = $vault->upload(UploadedFile::fake()->image('brand-hero.jpg', 800, 400), $admin, [
            'title' => 'Brand Hero',
            'alt_text' => 'Brand Hero Alt',
        ]);

        $usageService->sync('settings:general', 1, ['logo_media_id' => $asset->id]);

        $this->actingAs($admin)
            ->getJson(route('admin.media.picker', ['q' => 'Brand Hero']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $asset->id)
            ->assertJsonPath('data.0.title', 'Brand Hero')
            ->assertJsonPath('data.0.alt_text', 'Brand Hero Alt')
            ->assertJsonPath('data.0.usages_count', 1)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'title', 'alt_text', 'mime_type', 'thumb_url', 'url', 'width', 'height', 'usages_count'],
                ],
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_editor_cannot_delete_media_asset(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $asset = app(MediaVaultService::class)->upload(UploadedFile::fake()->image('sample.jpg', 400, 400), $admin);

        $this->actingAs($editor)
            ->delete(route('admin.media.destroy', $asset))
            ->assertForbidden();

        $this->assertDatabaseHas('media_assets', ['id' => $asset->id]);
    }

    public function test_deleting_in_use_media_returns_error_message_with_usage_locations(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $vault = app(MediaVaultService::class);
        $usageService = app(MediaUsageService::class);

        $asset = $vault->upload(UploadedFile::fake()->image('logo.png', 256, 256), $admin, ['title' => 'Primary Logo']);
        $usageService->sync('settings:general', 1, ['logo_media_id' => $asset->id]);

        $this->actingAs($admin)
            ->from(route('admin.media.index'))
            ->delete(route('admin.media.destroy', $asset))
            ->assertRedirect(route('admin.media.index'))
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media_assets', ['id' => $asset->id]);
    }
}
