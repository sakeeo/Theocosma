<?php

namespace Tests\Feature\Admin;

use App\Enums\ContentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Category;
use App\Models\ContactSubmission;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_sees_live_kpi_metrics_5_latest_posts_and_5_latest_contacts_with_unread_badge(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        Page::factory()->count(2)->published()->create();
        Page::factory()->count(1)->create(['status' => ContentStatus::Draft]);

        $category = Category::factory()->create();
        Post::factory()->count(6)->create([
            'category_id' => $category->id,
            'author_id' => $admin->id,
            'status' => ContentStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
        Post::factory()->create([
            'category_id' => $category->id,
            'author_id' => $admin->id,
            'title' => 'Latest Highlighted Post',
            'status' => ContentStatus::Draft,
        ]);

        MediaAsset::factory()->count(4)->create();

        ContactSubmission::factory()->count(2)->create(['status' => SubmissionStatus::New]);
        ContactSubmission::factory()->create([
            'name' => 'VIP Prospect',
            'subject' => 'Urgent Partnership',
            'status' => SubmissionStatus::Read,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('metrics', [
            'pages' => ['total' => 3, 'published' => 2, 'draft' => 1],
            'posts' => ['total' => 7, 'published' => 6, 'draft' => 1],
            'unreadContacts' => 2,
            'mediaCount' => 4,
        ]);
        $response->assertViewHas('recentPosts', fn ($posts): bool => count($posts) === 5);
        $response->assertViewHas('recentContacts', fn ($contacts): bool => count($contacts) === 3);
        $response->assertSee('Latest Highlighted Post');
        $response->assertSee('Urgent Partnership');
        $response->assertSee('Recent Contact Messages');
    }

    public function test_editor_sees_recent_posts_but_not_contact_messages_panel(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        ContactSubmission::factory()->create([
            'subject' => 'Confidential Lead Inquiry',
            'status' => SubmissionStatus::New,
        ]);

        $response = $this->actingAs($editor)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertDontSee('Recent Contact Messages');
        $response->assertDontSee('Confidential Lead Inquiry');
    }
}
