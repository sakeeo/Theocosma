<?php

namespace Tests\Feature\Public;

use App\Models\Redirect;
use App\Models\User;
use App\Services\Seo\DatabaseRedirector;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class UrlRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Cache::forget(DatabaseRedirector::CACHE_KEY);
    }

    public function test_active_redirect_returns_301_or_302_to_destination_url(): void
    {
        Redirect::query()->create([
            'source_path' => '/old-about',
            'destination_url' => '/about-us',
            'status_code' => 301,
            'is_active' => true,
        ]);

        Redirect::query()->create([
            'source_path' => '/promo-temp',
            'destination_url' => '/services',
            'status_code' => 302,
            'is_active' => true,
        ]);

        $this->get('/old-about')->assertRedirect('/about-us')->assertStatus(301);
        $this->get('/promo-temp')->assertRedirect('/services')->assertStatus(302);
    }

    public function test_inactive_redirect_returns_404(): void
    {
        Redirect::query()->create([
            'source_path' => '/disabled-legacy',
            'destination_url' => '/about-us',
            'status_code' => 301,
            'is_active' => false,
        ]);

        $this->get('/disabled-legacy')->assertNotFound();
    }

    public function test_rejects_self_redirect_and_circular_redirect_loop(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        // Self redirect
        $this->actingAs($admin)
            ->post(route('admin.redirects.store'), [
                'source_path' => '/same-page',
                'destination_url' => '/same-page',
                'status_code' => 301,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('destination_url');

        // Create A -> B
        $this->actingAs($admin)
            ->post(route('admin.redirects.store'), [
                'source_path' => '/page-a',
                'destination_url' => '/page-b',
                'status_code' => 301,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.redirects.index'));

        // Attempt B -> A (circular 2-hop loop)
        $this->actingAs($admin)
            ->post(route('admin.redirects.store'), [
                'source_path' => '/page-b',
                'destination_url' => '/page-a',
                'status_code' => 301,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('destination_url');
    }

    public function test_updating_or_deleting_redirect_flushes_redirect_cache(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $redirect = Redirect::query()->create([
            'source_path' => '/legacy-path',
            'destination_url' => '/target-one',
            'status_code' => 301,
            'is_active' => true,
        ]);

        // Warm cache
        $this->get('/legacy-path')->assertRedirect('/target-one')->assertStatus(301);
        $this->assertTrue(Cache::has(DatabaseRedirector::CACHE_KEY));

        // Update destination
        $this->actingAs($admin)
            ->put(route('admin.redirects.update', $redirect), [
                'source_path' => '/legacy-path',
                'destination_url' => '/target-two',
                'status_code' => 302,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.redirects.index'));

        $this->assertFalse(Cache::has(DatabaseRedirector::CACHE_KEY));
        $this->get('/legacy-path')->assertRedirect('/target-two')->assertStatus(302);

        // Delete redirect
        $this->actingAs($admin)
            ->delete(route('admin.redirects.destroy', $redirect))
            ->assertRedirect(route('admin.redirects.index'));

        $this->assertFalse(Cache::has(DatabaseRedirector::CACHE_KEY));
        $this->get('/legacy-path')->assertNotFound();
    }

    public function test_editor_gets_403_on_redirects_management(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $redirect = Redirect::query()->create([
            'source_path' => '/old',
            'destination_url' => '/new',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->actingAs($editor)->get(route('admin.redirects.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.redirects.create'))->assertForbidden();
        $this->actingAs($editor)->post(route('admin.redirects.store'), [
            'source_path' => '/a',
            'destination_url' => '/b',
            'status_code' => 301,
        ])->assertForbidden();
        $this->actingAs($editor)->delete(route('admin.redirects.destroy', $redirect))->assertForbidden();
    }
}
