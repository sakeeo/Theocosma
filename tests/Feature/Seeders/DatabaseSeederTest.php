<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_bootstraps_complete_working_cms_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        // Running a second time must be idempotent without duplicate errors
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('Build Digital Products');
        $this->get('/about')->assertOk()->assertSee('About');
        $this->get('/blog')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();

        $adminEmail = (string) env('CMS_ADMIN_EMAIL', 'admin@company.test');
        $admin = User::query()->where('email', $adminEmail)->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('Super Admin'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}
