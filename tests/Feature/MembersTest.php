<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Member;
use App\Models\Net;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MembersTest extends TestCase
{
    use RefreshDatabase;

    private User $nc;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.qrz.username' => null]);
        Http::fake(['callook.info/*' => Http::response(['status' => 'VALID', 'name' => 'JANE DOE', 'address' => ['line2' => 'FAIRFIELD, CT 06824'], 'current' => ['operClass' => 'GENERAL']])]);
        $this->club = Club::firstWhere('slug', 'gbarc');
        $this->nc = User::factory()->inClub($this->club)->create();
    }

    private function net(string $date): Net
    {
        $net = new Net(['name' => 'GBARC Weekly Net', 'net_date' => $date, 'sponsor' => 'GBARC', 'frequency' => 146.52, 'mode' => 'FM']);
        $net->club_id = $this->club->id;
        $net->save();

        return $net;
    }

    public function test_quick_add_from_a_check_in(): void
    {
        $net = $this->net(now()->toDateString());
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC/M'])
            ->assertJson(['member' => null])->json('id');

        $this->actingAs($this->nc)->postJson('/clubs/gbarc/members/quick', ['callsign' => 'KC1ABC/M'])
            ->assertCreated()->assertJsonPath('member.type', 'Full');

        $member = Member::firstWhere('callsign', 'KC1ABC');
        $this->assertSame('Jane', $member->first_name);
        $this->assertSame('Doe', $member->last_name);
        $this->assertSame('GENERAL', $member->license_class);

        // Adding again is harmless.
        $this->actingAs($this->nc)->postJson('/clubs/gbarc/members/quick', ['callsign' => 'KC1ABC'])->assertOk()->assertJson(['created' => false]);

        $this->actingAs($this->nc)->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['remarks' => 'x'])
            ->assertJsonPath('member.id', $member->id);
    }

    public function test_member_activity_is_tracked_by_callsign(): void
    {
        $member = Member::forceCreate(['club_id' => $this->club->id, 'callsign' => 'KC1ABC', 'first_name' => 'Jane', 'last_name' => 'Doe', 'membership_type' => 'Full', 'status' => 'active']);
        $this->net(now()->subWeek()->toDateString())->checkIns()->create(['callsign' => 'KC1ABC', 'name' => 'Jane', 'checked_in_at' => now()]);
        $this->net(now()->subWeeks(2)->toDateString())->checkIns()->create(['callsign' => 'KC1ABC/P', 'name' => 'Jane', 'checked_in_at' => now()]);
        $this->net(now()->subYears(2)->toDateString())->checkIns()->create(['callsign' => 'KC1ABC', 'name' => 'Jane', 'checked_in_at' => now()]);
        $this->net(now()->toDateString())->checkIns()->create(['callsign' => 'W1XYZ', 'name' => 'Bob', 'checked_in_at' => now()]);

        $this->assertSame(3, $member->checkIns()->count());

        $this->actingAs($this->nc)->get('/clubs/gbarc/members')->assertOk()->assertSee('KC1ABC')->assertSee('Jane Doe');
        $this->actingAs($this->nc)->get("/clubs/gbarc/members/{$member->id}")->assertOk()->assertSee('Net activity')->assertSee('KC1ABC/P');
    }

    public function test_create_edit_and_validate_members(): void
    {
        $this->actingAs($this->nc)->get('/clubs/gbarc/members/create?callsign=kc1abc')->assertOk()->assertSee('Jane');

        $this->actingAs($this->nc)->post('/clubs/gbarc/members', [
            'callsign' => 'kc1abc', 'first_name' => 'Jane', 'last_name' => 'Doe',
            'membership_type' => 'Family', 'status' => 'active', 'dues_paid_through' => '2027-12-31', 'arrl_member' => '1',
        ])->assertRedirect();

        $member = Member::firstWhere('callsign', 'KC1ABC');
        $this->assertTrue($member->arrl_member);
        $this->assertTrue($member->duesCurrent());

        // Duplicate callsign refused.
        $this->actingAs($this->nc)->post('/clubs/gbarc/members', ['callsign' => 'KC1ABC', 'membership_type' => 'Full', 'status' => 'active'])
            ->assertSessionHasErrors('callsign');

        $this->actingAs($this->nc)->put("/clubs/gbarc/members/{$member->id}", [
            'callsign' => 'KC1ABC', 'first_name' => 'Janie', 'membership_type' => 'Life', 'status' => 'lapsed',
        ])->assertRedirect();
        $this->assertSame('lapsed', $member->fresh()->status);

        $this->actingAs($this->nc)->get('/clubs/gbarc/members?status=lapsed')->assertSee('KC1ABC');
        $this->actingAs($this->nc)->get('/clubs/gbarc/members')->assertDontSee('Janie');
    }

    public function test_viewers_cannot_change_members(): void
    {
        $viewer = User::factory()->inClub($this->club, 'viewer')->create();
        $this->actingAs($viewer)->get('/clubs/gbarc/members')->assertOk();
        $this->actingAs($viewer)->postJson('/clubs/gbarc/members/quick', ['callsign' => 'KC1ABC'])->assertForbidden();
        $this->actingAs($viewer)->get('/clubs/gbarc/members/create')->assertForbidden();
    }
}
