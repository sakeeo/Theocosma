<?php

namespace Tests\Feature\Public;

use App\Enums\ContentStatus;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\PostService;
use App\Services\Media\MediaUsageService;
use App\Services\Pages\PageEditorService;
use App\Settings\GeneralSettings;
use App\Settings\SeoDefaultSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaTagsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_renders_custom_meta_title_description_canonical_robots_and_og_tags_for_page_and_post(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $page = app(PageEditorService::class)->save([
            'title' => 'Enterprise Solutions',
            'slug' => 'enterprise-solutions',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
            'seo' => [
                'title' => 'Custom Enterprise SEO Title',
                'description' => 'Custom meta description for enterprise page.',
                'canonical_url' => 'https://example.com/enterprise-solutions',
                'robots' => 'noindex, follow',
            ],
        ], $admin);

        $pageResponse = $this->get(route('public.pages.show', $page->slug));
        $pageResponse->assertOk();
        $pageResponse->assertSee('<title>Custom Enterprise SEO Title</title>', false);
        $pageResponse->assertSee('Custom meta description for enterprise page.', false);
        $pageResponse->assertSee('https://example.com/enterprise-solutions', false);
        $pageResponse->assertSee('noindex, follow', false);
        $pageResponse->assertSee('og:title', false);

        $post = app(PostService::class)->save([
            'title' => 'Engineering Culture',
            'slug' => 'engineering-culture',
            'excerpt' => 'Excerpt fallback.',
            'content' => '<p>Body</p>',
            'status' => ContentStatus::Published->value,
            'seo' => [
                'title' => 'Custom Post SEO Title',
                'description' => 'Custom post SEO description.',
                'robots' => 'index, follow',
            ],
        ], $admin);

        $postResponse = $this->get(route('public.blog.show', $post->slug));
        $postResponse->assertOk();
        $postResponse->assertSee('<title>Custom Post SEO Title</title>', false);
        $postResponse->assertSee('Custom post SEO description.', false);
        $postResponse->assertSee('og:type', false);
    }

    public function test_falls_back_to_content_fields_and_global_seo_defaults_when_page_seo_fields_are_empty(): void
    {
        $general = app(GeneralSettings::class);
        $general->site_name = 'Acme Corp';
        $general->save();

        $seoDefaults = app(SeoDefaultSettings::class);
        $seoDefaults->default_meta_title_suffix = ' | Acme Corp';
        $seoDefaults->default_meta_description = 'Global fallback company description.';
        $seoDefaults->save();

        $page = Page::factory()->published()->create([
            'title' => 'About Us',
            'slug' => 'about-us',
        ]);

        $response = $this->get(route('public.pages.show', $page->slug));
        $response->assertOk();
        $response->assertSee('<title>About Us | Acme Corp</title>', false);
        $response->assertSee('Global fallback company description.', false);
        $response->assertSee('rel="canonical"', false);

        $post = Post::factory()->create([
            'title' => 'Fallback Excerpt Article',
            'slug' => 'fallback-excerpt-article',
            'excerpt' => 'Article excerpt used as meta description.',
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $postResponse = $this->get(route('public.blog.show', $post->slug));
        $postResponse->assertOk();
        $postResponse->assertSee('<title>Fallback Excerpt Article | Acme Corp</title>', false);
        $postResponse->assertSee('Article excerpt used as meta description.', false);
    }

    public function test_syncs_seo_og_image_to_media_usages_to_prevent_accidental_deletion(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $ogAsset = MediaAsset::factory()->create();

        $page = app(PageEditorService::class)->save([
            'title' => 'OG Tracked Page',
            'slug' => 'og-tracked-page',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
            'seo' => [
                'og_media_id' => $ogAsset->id,
            ],
        ], $admin);

        $this->assertTrue(app(MediaUsageService::class)->getUsages($ogAsset)->isNotEmpty());
        $this->assertDatabaseHas('media_usages', [
            'media_asset_id' => $ogAsset->id,
            'usable_type' => Page::class,
            'usable_id' => $page->id,
            'field_key' => 'seo_og_media_id',
        ]);
    }
}
