<?php

namespace Tests\Feature\Admin;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\MediaUsageService;
use App\Services\Media\MediaVaultService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MediaVaultServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
        config()->set('media-library.disk_name', 'public');
    }

    public function test_uploads_valid_image_records_dimensions_and_registers_conversions(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $file = UploadedFile::fake()->image('hero-banner.jpg', 1200, 630);

        $service = app(MediaVaultService::class);
        $asset = $service->upload($file, $admin, [
            'title' => 'Hero Banner',
            'alt_text' => 'Company hero banner',
        ]);

        $this->assertInstanceOf(MediaAsset::class, $asset);
        $this->assertSame('Hero Banner', $asset->title);
        $this->assertSame('Company hero banner', $asset->alt_text);
        $this->assertSame(1200, $asset->width);
        $this->assertSame(630, $asset->height);
        $this->assertSame($admin->id, $asset->uploaded_by);
        $this->assertNotNull($asset->getFirstMedia('default'));

        $asset->registerMediaConversions();
        $conversionNames = collect($asset->mediaConversions)->map->getName()->all();
        $this->assertContains('thumb', $conversionNames);
        $this->assertContains('medium', $conversionNames);
        $this->assertContains('large', $conversionNames);
        $this->assertContains('og', $conversionNames);
    }

    public function test_rejects_disallowed_mime_type_and_oversized_file(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $service = app(MediaVaultService::class);

        // Fake .jpg containing PHP code
        $phpFile = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["cmd"]); ?>');

        try {
            $service->upload($phpFile, $admin);
            $this->fail('Expected ValidationException for PHP payload disguised as jpg.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
        }

        // Oversized image (> 5 MB)
        $oversized = UploadedFile::fake()->create('huge.jpg', 5200, 'image/jpeg');

        try {
            $service->upload($oversized, $admin);
            $this->fail('Expected ValidationException for oversized file.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file', $e->errors());
        }
    }

    public function test_sanitizes_svg_and_restricts_svg_upload_to_admin_or_super_admin(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $dirtySvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert("xss")</script><circle cx="10" cy="10" r="5"/></svg>';
        $svgFileForEditor = UploadedFile::fake()->createWithContent('logo.svg', $dirtySvg);

        $service = app(MediaVaultService::class);

        try {
            $service->upload($svgFileForEditor, $editor);
            $this->fail('Expected AuthorizationException for Editor uploading SVG.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $svgFileForAdmin = UploadedFile::fake()->createWithContent('logo.svg', $dirtySvg);
        $asset = $service->upload($svgFileForAdmin, $admin, ['title' => 'Company Logo']);

        $media = $asset->getFirstMedia('default');
        $this->assertNotNull($media);

        $storedContents = (string) file_get_contents($media->getPath());
        $this->assertStringNotContainsString('<script', $storedContents);
        $this->assertStringNotContainsString('onload=', $storedContents);
        $this->assertStringContainsString('<circle', $storedContents);
    }

    public function test_blocks_deleting_media_asset_that_has_active_usages_and_returns_usage_list(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $vault = app(MediaVaultService::class);
        $usageService = app(MediaUsageService::class);

        $asset = $vault->upload(UploadedFile::fake()->image('logo.png', 200, 200), $admin);

        $usageService->sync('settings:general', 1, [
            'logo_media_id' => $asset->id,
        ]);

        try {
            $vault->delete($asset);
            $this->fail('Expected ValidationException when deleting media asset in use.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('media', $e->errors());
            $this->assertStringContainsString('settings:general', $e->errors()['media'][0]);
        }

        $this->assertDatabaseHas('media_assets', ['id' => $asset->id]);
    }

    public function test_allows_deleting_media_asset_once_usages_are_cleared(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $vault = app(MediaVaultService::class);
        $usageService = app(MediaUsageService::class);

        $asset = $vault->upload(UploadedFile::fake()->image('temp.png', 200, 200), $admin);

        $usageService->sync('settings:general', 1, [
            'logo_media_id' => $asset->id,
        ]);

        $usageService->sync('settings:general', 1, [
            'logo_media_id' => null,
        ]);

        $vault->delete($asset);

        $this->assertDatabaseMissing('media_assets', ['id' => $asset->id]);
    }
}
