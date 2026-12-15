<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Club;
use App\Models\Net;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubsTest extends TestCase
{
    use RefreshDatabase;

    private function net(Club $club): Net
    {
        $net = new Net(['name' => 'Weekly Net', 'net_date' => '2026-12-15', 'sponsor' => $club->short_name, 'frequency' => 146.52, 'mode' => 'FM']);
        $net->club_id = $club->id;
        $net->save();

        return $net;
    }

    public function test_gbarc_is_the_first_club(): void
    {
        $this->assertSame('Greater Bridgeport Amateur Radio Club', Club::orderBy('id')->first()->name);
    }

    public function test_platform_admin_adds_a_club(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();
        $other = User::factory()->create(['email' => 'pres@example.com']);

        $this->actingAs($admin)->get('/admin/clubs')->assertOk()->assertSee('GBARC');
        $this->actingAs($admin)->post('/admin/clubs', [
            'name' => 'Newtown Radio Club', 'short_name' => 'NRC', 'admin_email' => 'pres@example.com',
        ])->assertRedirect('/clubs/nrc/settings');

        $nrc = Club::firstWhere('slug', 'nrc');
        $this->assertSame(Role::Admin, $other->roleIn($nrc));
        $this->actingAs($admin)->get('/clubs/nrc/settings')->assertOk()->assertSee('Newtown Radio Club');
    }

    public function test_clubs_are_kept_apart(): void
    {
        $gbarc = Club::firstWhere('slug', 'gbarc');
        $other = Club::factory()->create(['slug' => 'other', 'short_name' => 'OTHER']);
        $theirNet = $this->net($other);
        $nc = User::factory()->inClub($gbarc)->create();

        $this->actingAs($nc)->get('/clubs/other')->assertForbidden();
        $this->actingAs($nc)->get('/clubs/other/nets')->assertForbidden();
        // A net from another club can't be reached through your own club's address.
        $this->actingAs($nc)->get("/clubs/gbarc/nets/{$theirNet->id}")->assertNotFound();
        $this->actingAs($nc)->postJson("/clubs/gbarc/nets/{$theirNet->id}/check-ins", ['callsign' => 'W1AW'])->assertNotFound();
        $this->actingAs($nc)->get('/clubs/gbarc/nets')->assertOk()->assertDontSee('OTHER');
    }

    public function test_net_control_cannot_open_club_settings(): void
    {
        $nc = User::factory()->inClub(Club::firstWhere('slug', 'gbarc'))->create();
        $this->actingAs($nc)->get('/clubs/gbarc/settings')->assertForbidden();
    }

    public function test_club_admin_manages_their_team(): void
    {
        $gbarc = Club::firstWhere('slug', 'gbarc');
        $admin = User::factory()->inClub($gbarc, 'admin')->withTwoFactor()->create();

        $this->actingAs($admin)->get('/clubs/gbarc/settings')->assertOk()->assertSee('Team');

        // New person gets an account.
        $this->actingAs($admin)->post('/clubs/gbarc/settings/team', [
            'email' => 'new@example.com', 'role' => 'net_control', 'name' => 'New Op', 'callsign' => 'kb1new',
            'password' => 'Str0ngPassword!', 'password_confirmation' => 'Str0ngPassword!',
        ])->assertRedirect();
        $new = User::firstWhere('email', 'new@example.com');
        $this->assertSame(Role::NetControl, $new->roleIn($gbarc));

        // Existing person needs only an email.
        $existing = User::factory()->create(['email' => 'old@example.com']);
        $this->actingAs($admin)->post('/clubs/gbarc/settings/team', ['email' => 'old@example.com', 'role' => 'viewer'])->assertRedirect();
        $this->assertSame(Role::Viewer, $existing->roleIn($gbarc));

        // New person without details is refused.
        $this->actingAs($admin)->post('/clubs/gbarc/settings/team', ['email' => 'nobody@example.com', 'role' => 'viewer'])
            ->assertSessionHasErrors(['name', 'password']);

        $this->actingAs($admin)->put("/clubs/gbarc/settings/team/{$new->id}", ['role' => 'admin'])->assertRedirect();
        $this->assertSame(Role::Admin, $new->roleIn($gbarc));

        $this->actingAs($admin)->delete("/clubs/gbarc/settings/team/{$existing->id}")->assertRedirect();
        $this->assertNull($existing->roleIn($gbarc));
    }

    public function test_last_club_admin_cannot_be_removed(): void
    {
        $gbarc = Club::firstWhere('slug', 'gbarc');
        $admin = User::factory()->inClub($gbarc, 'admin')->withTwoFactor()->create();

        $this->actingAs($admin)->put("/clubs/gbarc/settings/team/{$admin->id}", ['role' => 'viewer'])->assertSessionHasErrors('team');
        $this->assertSame(Role::Admin, $admin->roleIn($gbarc));
    }

    public function test_users_from_another_club_cannot_be_changed_via_your_club(): void
    {
        $gbarc = Club::firstWhere('slug', 'gbarc');
        $other = Club::factory()->create(['slug' => 'other']);
        $admin = User::factory()->inClub($gbarc, 'admin')->withTwoFactor()->create();
        $stranger = User::factory()->inClub($other, 'admin')->create();

        $this->actingAs($admin)->delete("/clubs/gbarc/settings/team/{$stranger->id}")->assertNotFound();
    }

    public function test_one_person_in_two_clubs_sees_both(): void
    {
        $gbarc = Club::firstWhere('slug', 'gbarc');
        $other = Club::factory()->create(['slug' => 'other', 'name' => 'Other Radio Club']);
        $user = User::factory()->inClub($gbarc)->create();
        $user->clubs()->attach($other->id, ['role' => 'viewer']);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Other Radio Club')->assertSee('Greater Bridgeport');
        $this->actingAs($user)->get('/clubs/other/nets')->assertOk()->assertDontSee('Start a net');
    }
}
