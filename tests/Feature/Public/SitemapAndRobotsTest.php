<?php

namespace Tests\Feature\Public;

use App\Enums\ContentStatus;
use App\Jobs\GenerateSitemapJob;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\PostService;
use App\Services\Pages\PageEditorService;
use App\Services\Seo\SitemapGeneratorService;
use App\Settings\SeoDefaultSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SitemapAndRobotsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_sitemap_includes_published_indexable_pages_and_posts_only(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $home = Page::factory()->published()->homepage()->create(['title' => 'Home', 'slug' => 'home']);
        $about = Page::factory()->published()->create(['title' => 'About', 'slug' => 'about']);
        $draft = Page::factory()->create(['title' => 'Draft', 'slug' => 'draft-secret', 'status' => ContentStatus::Draft]);
        $noindexPage = app(PageEditorService::class)->save([
            'title' => 'Private Legal',
            'slug' => 'private-legal',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
            'seo' => ['robots' => 'noindex, nofollow'],
        ], $admin);

        $category = Category::factory()->create(['name' => 'News', 'slug' => 'news']);
        $publishedPost = Post::factory()->create([
            'category_id' => $category->id,
            'title' => 'Published News',
            'slug' => 'published-news',
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ]);
        $futurePost = Post::factory()->create([
            'category_id' => $category->id,
            'title' => 'Future News',
            'slug' => 'future-news',
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        app(SitemapGeneratorService::class)->forgetCache();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $response->assertSee(url('/'), false);
        $response->assertSee(route('public.pages.show', $about->slug), false);
        $response->assertSee(route('public.blog.show', $publishedPost->slug), false);
        $response->assertSee(route('public.blog.category', $category->slug), false);
        $response->assertDontSee($draft->slug, false);
        $response->assertDontSee($noindexPage->slug, false);
        $response->assertDontSee($futurePost->slug, false);
    }

    public function test_robots_txt_returns_dynamic_rules_and_sitemap_directive(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));

        $seoDefaults = app(SeoDefaultSettings::class);
        $seoDefaults->robots_txt_custom_rules = "Disallow: /private-portal\nCrawl-delay: 5";
        $seoDefaults->save();

        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Disallow: /admin', false);
        $response->assertSee('Disallow: /private-portal', false);
        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_publishing_page_or_post_dispatches_generate_sitemap_job(): void
    {
        Queue::fake();

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        app(PageEditorService::class)->save([
            'title' => 'Services',
            'slug' => 'services',
            'template' => 'default',
            'status' => ContentStatus::Published->value,
            'is_homepage' => false,
        ], $admin);

        app(PostService::class)->save([
            'title' => 'Launch Update',
            'slug' => 'launch-update',
            'content' => '<p>Body</p>',
            'status' => ContentStatus::Published->value,
        ], $admin);

        Queue::assertPushed(GenerateSitemapJob::class, 2);
    }
}
