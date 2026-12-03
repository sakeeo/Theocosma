<?php

namespace Tests\Unit;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\User;
use App\Services\Seo\StructuredDataService;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StructuredDataServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_valid_organization_and_website_json_ld_for_homepage(): void
    {
        $general = app(GeneralSettings::class);
        $general->site_name = 'Acme Industries';
        $general->save();

        $company = app(CompanySettings::class);
        $company->company_email = 'hello@acme.test';
        $company->company_phone = '+62-21-555-0100';
        $company->save();

        $social = app(SocialSettings::class);
        $social->linkedin_url = 'https://linkedin.com/company/acme';
        $social->save();

        $homepage = Page::factory()->published()->homepage()->create([
            'title' => 'Home',
            'slug' => 'home',
        ]);
        $homepage->load(['activeSections', 'seo']);

        $scripts = app(StructuredDataService::class)->forPage($homepage);
        $decoded = $this->decodeJsonLdScripts($scripts);

        $types = array_column($decoded, '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
    }

    public function test_generates_webpage_breadcrumb_and_faq_json_ld_for_inner_page_with_faq(): void
    {
        $parent = Page::factory()->published()->create(['title' => 'Company', 'slug' => 'company']);
        $page = Page::factory()->published()->create([
            'parent_id' => $parent->id,
            'title' => 'FAQ',
            'slug' => 'faq',
        ]);

        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'faq',
            'sort_order' => 1,
            'is_active' => true,
            'content' => [
                'heading' => 'Frequently Asked Questions',
                'enable_faq_schema' => true,
                'items' => [
                    [
                        'question' => 'What services do you provide?',
                        'answer_html' => '<p>We build enterprise software.</p>',
                    ],
                    [
                        'question' => 'Where are you located?',
                        'answer_html' => '<p>Jakarta, Indonesia.</p>',
                    ],
                ],
            ],
        ]);

        $page->load(['activeSections', 'seo', 'parent']);

        $scripts = app(StructuredDataService::class)->forPage($page);
        $decoded = $this->decodeJsonLdScripts($scripts);

        $types = array_column($decoded, '@type');
        $this->assertContains('WebPage', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('FAQPage', $types);

        $faq = collect($decoded)->firstWhere('@type', 'FAQPage');
        $this->assertCount(2, $faq['mainEntity']);
        $this->assertSame('What services do you provide?', $faq['mainEntity'][0]['name']);
    }

    public function test_generates_article_and_breadcrumb_json_ld_for_blog_post(): void
    {
        $author = User::factory()->create(['name' => 'Siti Rahma']);
        $category = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);

        $post = Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Modern Architecture Guide',
            'slug' => 'modern-architecture-guide',
            'excerpt' => 'A practical guide.',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        $post->load(['category', 'author', 'featuredMedia.media', 'seo']);

        $scripts = app(StructuredDataService::class)->forPost($post);
        $decoded = $this->decodeJsonLdScripts($scripts);

        $types = array_column($decoded, '@type');
        $this->assertContains('Article', $types);
        $this->assertContains('BreadcrumbList', $types);

        $article = collect($decoded)->firstWhere('@type', 'Article');
        $this->assertSame('Modern Architecture Guide', $article['headline']);
        $this->assertSame('Siti Rahma', $article['author']['name']);
        $this->assertNotEmpty($article['datePublished']);
    }

    /**
     * @param  list<string>  $scripts
     * @return list<array<string, mixed>>
     */
    private function decodeJsonLdScripts(array $scripts): array
    {
        $decoded = [];

        foreach ($scripts as $script) {
            preg_match('/<script[^>]*>(.*?)<\/script>/s', $script, $matches);
            $this->assertNotEmpty($matches[1] ?? '', 'Expected valid <script type="application/ld+json"> wrapper.');
            $json = json_decode(trim($matches[1]), true, 512, JSON_THROW_ON_ERROR);
            $this->assertIsArray($json);
            $decoded[] = $json;
        }

        return $decoded;
    }
}
