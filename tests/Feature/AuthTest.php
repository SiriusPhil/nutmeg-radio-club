<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertSee('nutmeg-logo', false)->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_can_sign_in_and_it_is_logged(): void
    {
        $user = User::factory()->inClub(Club::firstWhere('slug', 'gbarc'))->create(['email' => 'nc@example.com']);

        $this->post('/login', ['email' => 'NC@example.com', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Greater Bridgeport Amateur Radio Club');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'login']);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        User::factory()->create(['email' => 'gone@example.com', 'is_active' => false]);

        $this->post('/login', ['email' => 'gone@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out_mid_session(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'nc@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'nc@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'nc@example.com', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'login_failed']);
    }

    public function test_admin_must_turn_on_two_factor_first(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/account');
        $this->actingAs($admin)->get('/account')->assertOk()->assertSee('Turn on two-factor');
    }

    public function test_admin_with_two_factor_gets_in(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('My clubs')->assertSee('Greater Bridgeport Amateur Radio Club');
        $this->actingAs($admin)->get('/clubs/gbarc')->assertOk()->assertSee('Recent nets');
    }

    public function test_club_admin_must_turn_on_two_factor_too(): void
    {
        $clubAdmin = User::factory()->inClub(Club::firstWhere('slug', 'gbarc'), 'admin')->create();

        $this->actingAs($clubAdmin)->get('/clubs/gbarc')->assertRedirect('/account');
    }

    public function test_two_factor_user_is_challenged_at_login(): void
    {
        User::factory()->admin()->withTwoFactor()->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk()->assertSee('Two-factor check');
    }
}
