<?php

namespace Tests\Unit;

use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\Pages\SectionHydratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SectionHydratorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hydrates_multiple_sections_and_nested_media_ids_with_constant_batch_queries(): void
    {
        $page = Page::factory()->published()->create();
        $assets = MediaAsset::factory()->count(8)->create();

        $sections = collect([
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'hero',
                'sort_order' => 1,
                'content' => [
                    'headline' => 'Hero',
                    'background_media_id' => $assets[0]->id,
                ],
            ]),
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'about',
                'sort_order' => 2,
                'content' => [
                    'heading' => 'About',
                    'media_id' => $assets[1]->id,
                ],
            ]),
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'services',
                'sort_order' => 3,
                'content' => [
                    'heading' => 'Services',
                    'items' => [
                        ['title' => 'S1', 'media_id' => $assets[2]->id],
                        ['title' => 'S2', 'media_id' => $assets[3]->id],
                    ],
                ],
            ]),
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'testimonials',
                'sort_order' => 4,
                'content' => [
                    'heading' => 'Testimonials',
                    'items' => [
                        ['name' => 'A', 'quote' => 'Great', 'avatar_media_id' => $assets[4]->id],
                        ['name' => 'B', 'quote' => 'Super', 'avatar_media_id' => $assets[5]->id],
                    ],
                ],
            ]),
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'clients_partners',
                'sort_order' => 5,
                'content' => [
                    'heading' => 'Clients',
                    'items' => [
                        ['name' => 'C1', 'logo_media_id' => $assets[6]->id],
                        ['name' => 'C2', 'logo_media_id' => $assets[7]->id],
                    ],
                ],
            ]),
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $mediaMap = app(SectionHydratorService::class)->hydrate($sections);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(8, $mediaMap);
        foreach ($assets as $asset) {
            $this->assertTrue($mediaMap->has($asset->id));
            $this->assertTrue($mediaMap->get($asset->id)->relationLoaded('media'));
        }

        // 1 query for media_assets + 1 eager load query for media = 2 queries total regardless of 5 sections & 8 media IDs
        $this->assertLessThanOrEqual(2, count($queries));
    }

    public function test_sections_without_media_return_empty_collection_without_executing_any_queries(): void
    {
        $page = Page::factory()->published()->create();

        $sections = collect([
            PageSection::factory()->create([
                'page_id' => $page->id,
                'type' => 'cta',
                'sort_order' => 1,
                'content' => [
                    'heading' => 'Ready?',
                    'button_label' => 'Contact',
                    'button_url' => '/contact',
                ],
            ]),
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $mediaMap = app(SectionHydratorService::class)->hydrate($sections);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertTrue($mediaMap->isEmpty());
        $this->assertCount(0, $queries);
    }
}
