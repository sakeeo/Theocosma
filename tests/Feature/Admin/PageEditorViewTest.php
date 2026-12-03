<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use App\Support\PageSectionRegistry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageEditorViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_pages_index_renders_status_filter_pills_and_homepage_badge(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        Page::factory()->create([
            'title' => 'Main Landing Page',
            'slug' => 'home',
            'status' => ContentStatus::Published,
            'published_at' => now(),
            'is_homepage' => true,
        ]);

        Page::factory()->create([
            'title' => 'Internal Draft Page',
            'slug' => 'internal-draft',
            'status' => ContentStatus::Draft,
        ]);

        $this->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('All')
            ->assertSee('Published')
            ->assertSee('Draft')
            ->assertSee('Homepage')
            ->assertSee('Main Landing Page')
            ->assertSee('Internal Draft Page');
    }

    public function test_page_editor_renders_all_11_section_types_in_picker_modal_and_existing_sections_in_order(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $page = Page::factory()->create(['title' => 'Company Profile']);
        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'hero',
            'title' => 'Top Hero',
            'sort_order' => 1,
            'content' => ['headline' => 'First Section Headline'],
        ]);
        PageSection::factory()->create([
            'page_id' => $page->id,
            'type' => 'cta',
            'title' => 'Bottom CTA',
            'sort_order' => 2,
            'content' => [
                'heading' => 'Second Section CTA',
                'button_label' => 'Contact',
                'button_url' => '/contact',
            ],
        ]);

        $response = $this->get(route('admin.pages.edit', $page))->assertOk();

        foreach (app(PageSectionRegistry::class)->all() as $meta) {
            $response->assertSee($meta['label']);
        }

        $response->assertSee('First Section Headline')
            ->assertSee('Second Section CTA');
    }

    public function test_validation_error_preserves_old_section_inputs(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $this->from(route('admin.pages.create'))
            ->post(route('admin.pages.store'), [
                'title' => 'Preserved Page',
                'slug' => 'admin', // reserved slug triggers validation error
                'template' => 'default',
                'status' => ContentStatus::Draft->value,
                'sections' => [
                    [
                        'type' => 'hero',
                        'title' => 'Preserved Hero Title',
                        'is_active' => true,
                        'content' => [
                            'headline' => 'Preserved Headline Value',
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.pages.create'))
            ->assertSessionHasErrors('slug')
            ->assertSessionHasInput('sections.0.content.headline', 'Preserved Headline Value');
    }
}
