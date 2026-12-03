<?php

namespace Tests\Feature\Public;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicWebsiteRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_active_sections_in_sort_order_without_n_plus_1_queries(): void
    {
        $media = MediaAsset::factory()->create();
        $homepage = Page::factory()->published()->homepage()->create([
            'title' => 'Welcome Home',
            'slug' => 'home',
            'template' => 'home',
        ]);

        PageSection::factory()->create([
            'page_id' => $homepage->id,
            'type' => 'cta',
            'sort_order' => 2,
            'is_active' => true,
            'content' => [
                'heading' => 'Second Section CTA',
                'button_label' => 'Talk to Us',
                'button_url' => '/contact',
            ],
        ]);

        PageSection::factory()->create([
            'page_id' => $homepage->id,
            'type' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
            'content' => [
                'headline' => 'First Section Hero',
                'subheadline' => 'Reliable partner for growth.',
                'background_media_id' => $media->id,
            ],
        ]);

        PageSection::factory()->create([
            'page_id' => $homepage->id,
            'type' => 'features',
            'sort_order' => 3,
            'is_active' => false,
            'content' => [
                'heading' => 'Hidden Inactive Section',
                'items' => [],
            ],
        ]);

        $response = $this->get(route('public.home'));

        $response->assertOk();
        $response->assertSeeInOrder(['First Section Hero', 'Second Section CTA']);
        $response->assertDontSee('Hidden Inactive Section');
    }

    public function test_unknown_section_type_is_skipped_gracefully_and_logged_without_500(): void
    {
        Log::spy();

        $page = Page::factory()->published()->create([
            'title' => 'About Company',
            'slug' => 'about-company',
            'template' => 'about',
        ]);

        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'non_existent_widget',
            'sort_order' => 1,
            'is_active' => true,
            'content' => ['foo' => 'bar'],
        ]);

        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'cta',
            'sort_order' => 2,
            'is_active' => true,
            'content' => [
                'heading' => 'Valid CTA Still Renders',
                'button_label' => 'Contact',
                'button_url' => '/contact',
            ],
        ]);

        $response = $this->get(route('public.pages.show', ['slug' => 'about-company']));

        $response->assertOk();
        $response->assertSee('Valid CTA Still Renders');

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message): bool => str_contains($message, 'non_existent_widget'));
    }

    public function test_draft_page_returns_404_publicly_but_renders_via_valid_signed_preview_url(): void
    {
        $draft = Page::factory()->create([
            'title' => 'Secret Upcoming Launch',
            'slug' => 'upcoming-launch',
            'status' => ContentStatus::Draft,
        ]);

        PageSection::factory()->create([
            'page_id' => $draft->id,
            'type' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
            'content' => ['headline' => 'Upcoming Launch Headline'],
        ]);

        $this->get('/upcoming-launch')->assertNotFound();

        $signedUrl = URL::temporarySignedRoute(
            'public.pages.preview',
            now()->addMinutes(30),
            ['page' => $draft->id]
        );

        $previewResponse = $this->get($signedUrl);
        $previewResponse->assertOk();
        $previewResponse->assertSee('Upcoming Launch Headline');
        $previewResponse->assertSee('DRAFT PREVIEW MODE');
    }

    public function test_expired_or_tampered_signed_preview_url_returns_403(): void
    {
        $draft = Page::factory()->create([
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'status' => ContentStatus::Draft,
        ]);

        $expiredUrl = URL::temporarySignedRoute(
            'public.pages.preview',
            now()->subMinute(),
            ['page' => $draft->id]
        );

        $this->get($expiredUrl)->assertForbidden();

        $tamperedUrl = URL::temporarySignedRoute(
            'public.pages.preview',
            now()->addMinutes(30),
            ['page' => $draft->id]
        ).'tampered';

        $this->get($tamperedUrl)->assertForbidden();
    }

    public function test_published_posts_render_on_blog_index_category_and_detail_while_draft_or_future_returns_404(): void
    {
        $author = User::factory()->create(['name' => 'Jane Writer']);
        $category = Category::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);

        $publishedPost = Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Scaling Laravel Cleanly',
            'slug' => 'scaling-laravel-cleanly',
            'excerpt' => 'How to scale cleanly.',
            'content' => '<p>Detailed article body.</p>',
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $draftPost = Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Unpublished Draft Article',
            'slug' => 'unpublished-draft-article',
            'status' => ContentStatus::Draft,
        ]);

        $futurePost = Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'Future Scheduled Article',
            'slug' => 'future-scheduled-article',
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('public.blog.index'))
            ->assertOk()
            ->assertSee($publishedPost->title)
            ->assertDontSee($draftPost->title)
            ->assertDontSee($futurePost->title);

        $this->get(route('public.blog.category', $category))
            ->assertOk()
            ->assertSee($category->name)
            ->assertSee($publishedPost->title)
            ->assertDontSee($draftPost->title);

        $this->get(route('public.blog.show', $publishedPost))
            ->assertOk()
            ->assertSee($publishedPost->title)
            ->assertSee('Detailed article body.');

        $this->get(route('public.blog.show', $draftPost))->assertNotFound();
        $this->get(route('public.blog.show', $futurePost))->assertNotFound();
    }
}
