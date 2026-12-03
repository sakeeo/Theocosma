<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_from_admin_dashboard_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_super_admin_sees_all_four_sidebar_groups_and_dashboard_shell(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $response = $this->actingAs($superAdmin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Overview');
        $response->assertSee('Content');
        $response->assertSee('Website');
        $response->assertSee('System');
        $response->assertSee('Dashboard');
        $response->assertSee('Pages');
        $response->assertSee('Blog Posts');
        $response->assertSee('Categories');
        $response->assertSee('Media Library');
        $response->assertSee('Navigation Menus');
        $response->assertSee('URL Redirects');
        $response->assertSee('Contact Submissions');
        $response->assertSee('Users');
        $response->assertSee('Roles &amp; Permissions', false);
        $response->assertSee('Website Settings');
        $response->assertSee('Activity Logs');
        $response->assertSee('Total Pages');
        $response->assertSee('Total Blog Posts');
        $response->assertSee('Unread Contact Messages');
        $response->assertSee('Media Assets Vault');
    }

    public function test_editor_only_sees_permitted_sidebar_groups_and_items(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $response = $this->actingAs($editor)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Overview');
        $response->assertSee('Content');
        $response->assertSee('Dashboard');
        $response->assertSee('Pages');
        $response->assertSee('Blog Posts');
        $response->assertSee('Categories');
        $response->assertSee('Media Library');

        $response->assertDontSee('data-sidebar-group="website"', false);
        $response->assertDontSee('data-sidebar-group="system"', false);
        $response->assertDontSee('Navigation Menus');
        $response->assertDontSee('URL Redirects');
        $response->assertDontSee('Contact Submissions');
        $response->assertDontSee('Users');
        $response->assertDontSee('Roles &amp; Permissions', false);
        $response->assertDontSee('Website Settings');
        $response->assertDontSee('Activity Logs');
    }

    public function test_admin_sees_system_group_without_roles_link(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('data-sidebar-group="system"', false);
        $response->assertSee('Users');
        $response->assertSee('Website Settings');
        $response->assertDontSee('Activity Logs');
        $response->assertDontSee('Roles &amp; Permissions', false);
    }
}
