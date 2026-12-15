<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Pat Operator', 'callsign' => 'n1pat', 'email' => 'Pat@Example.com',
            'role' => 'net_control', 'is_active' => '1',
            'password' => 'Str0ngPassword!', 'password_confirmation' => 'Str0ngPassword!',
        ])->assertRedirect('/admin/users');

        $pat = User::firstWhere('email', 'pat@example.com');
        $this->assertSame('N1PAT', $pat->callsign);
        $this->assertSame(Role::NetControl, $pat->role);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user_created']);
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Pat', 'email' => 'pat@example.com', 'role' => 'viewer',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'viewer', 'is_active' => '0',
        ])->assertRedirect();

        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $nc = User::factory()->create();
        $this->actingAs($nc)->get('/admin/users')->assertForbidden();
        $this->actingAs($nc)->get('/admin/audit-log')->assertForbidden();
    }
}
