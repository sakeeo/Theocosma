<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_login_and_updates_last_login_at_and_logs_activity(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
            'is_active' => true,
            'last_login_at' => null,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));

        $user->refresh();
        $this->assertNotNull($user->last_login_at);

        $activity = Activity::query()
            ->where('log_name', 'auth')
            ->where('causer_id', $user->id)
            ->where('description', 'login')
            ->first();

        $this->assertNotNull($activity);
    }

    public function test_inactive_user_cannot_login_even_with_valid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret-password'),
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_deactivated_user_with_existing_session_is_logged_out_on_admin_request(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->actingAs($user);

        // Admin deactivates the user while their session is still active
        $user->forceFill(['is_active' => false])->save();

        $response = $this->get('/admin');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_unauthenticated_visitor_is_redirected_to_login_from_admin(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect(route('login'));
    }

    public function test_sixth_failed_login_attempt_within_one_minute_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('correct-password'),
            'is_active' => true,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors('email');
        }

        $sixthResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $sixthResponse->assertStatus(429);
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $oldToken = session()->token();

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertNotSame($oldToken, session()->token());
    }
}
