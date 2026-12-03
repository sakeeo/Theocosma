<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_public_and_admin_responses_include_required_security_headers(): void
    {
        $publicResponse = $this->get(route('public.home'));
        $publicResponse->assertOk();
        $publicResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $publicResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $publicResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $adminResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $adminResponse->assertOk();
        $adminResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $adminResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $adminResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_renders_custom_404_and_403_error_pages(): void
    {
        config()->set('app.debug', false);

        $notFound = $this->get('/this-page-does-not-exist-anywhere');
        $notFound->assertNotFound();
        $notFound->assertSee('Page Not Found');
        $notFound->assertDontSee('Stack trace');

        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $forbidden = $this->actingAs($editor)->get(route('admin.menus.index'));
        $forbidden->assertForbidden();
        $forbidden->assertSee('Access Denied');
        $forbidden->assertDontSee('Stack trace');
    }
}
