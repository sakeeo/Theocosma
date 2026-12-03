<?php

namespace Tests\Unit;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_scope_excludes_draft_and_future_scheduled_pages(): void
    {
        $published = Page::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ]);

        $draft = Page::factory()->create([
            'status' => ContentStatus::Draft,
            'published_at' => now()->subHour(),
        ]);

        $scheduled = Page::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $ids = Page::query()->published()->pluck('id')->all();

        $this->assertContains($published->id, $ids);
        $this->assertNotContains($draft->id, $ids);
        $this->assertNotContains($scheduled->id, $ids);
    }

    public function test_page_active_sections_returns_only_active_ordered_sections(): void
    {
        $page = Page::factory()->create();

        $second = PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'about',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $first = PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'hero',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'cta',
            'sort_order' => 3,
            'is_active' => false,
        ]);

        $activeIds = $page->activeSections()->pluck('id')->all();

        $this->assertSame([$first->id, $second->id], $activeIds);
    }
}
