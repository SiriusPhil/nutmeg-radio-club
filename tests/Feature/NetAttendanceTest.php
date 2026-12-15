<?php

namespace Tests\Feature;

use App\Models\Callsign;
use App\Models\Club;
use App\Models\Net;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NetAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $nc;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.qrz.username' => null]);
        Http::fake(['callook.info/*' => Http::response(['status' => 'VALID', 'name' => 'JANE DOE', 'address' => ['line2' => 'FAIRFIELD, CT 06824']])]);
        $this->club = Club::firstWhere('slug', 'gbarc');
        $this->nc = User::factory()->inClub($this->club)->create(['callsign' => 'W1NC']);
    }

    private function makeNet(array $attrs = []): Net
    {
        $net = new Net($attrs + [
            'name' => 'GBARC Weekly Net', 'net_date' => '2026-12-15', 'sponsor' => 'GBARC',
            'frequency' => 146.52, 'mode' => 'FM',
        ]);
        $net->club_id = $this->club->id;
        $net->save();

        return $net;
    }

    public function test_net_control_can_create_a_net(): void
    {
        $this->actingAs($this->nc)->get('/clubs/gbarc/nets/create')->assertOk()->assertSee('Start a net');

        $this->actingAs($this->nc)->post('/clubs/gbarc/nets', [
            'name' => 'GBARC Weekly Net', 'net_date' => '2026-12-15', 'start_time' => '20:00',
            'sponsor' => 'GBARC', 'net_control_callsign' => 'kc1abc', 'frequency' => '146.52', 'mode' => 'FM',
        ])->assertRedirect();

        $net = Net::first();
        $this->assertSame('KC1ABC', $net->net_control_callsign);
        $this->assertSame('Jane Doe', $net->net_control_name);
        $this->assertSame('146.520 MHz', $net->frequencyLabel());
    }

    public function test_check_in_returns_name_immediately(): void
    {
        $net = $this->makeNet();

        $this->actingAs($this->nc)
            ->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'kc1abc'])
            ->assertCreated()
            ->assertJson(['callsign' => 'KC1ABC', 'name' => 'Jane', 'full_name' => 'Jane Doe', 'location' => 'Fairfield, CT', 'first_time' => true, 'duplicate' => false]);

        $this->actingAs($this->nc)
            ->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC'])
            ->assertOk()->assertJson(['duplicate' => true]);

        $this->assertSame(1, $net->checkIns()->count());
    }

    public function test_repeat_visitor_is_counted(): void
    {
        $old = $this->makeNet(['net_date' => '2026-12-08']);
        $old->checkIns()->create(['callsign' => 'KC1ABC', 'name' => 'Jane', 'checked_in_at' => now()]);
        $net = $this->makeNet();

        $this->actingAs($this->nc)
            ->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC/M'])
            ->assertCreated()->assertJson(['prior_check_ins' => 1, 'first_time' => false]);
    }

    public function test_invalid_callsign_is_rejected(): void
    {
        $net = $this->makeNet();
        $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'HELLO'])->assertStatus(422);
    }

    public function test_editing_a_name_remembers_it(): void
    {
        $net = $this->makeNet();
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC'])->json('id');

        $this->actingAs($this->nc)
            ->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['name' => 'Janie', 'acknowledged' => true])
            ->assertOk()->assertJson(['name' => 'Janie', 'acknowledged' => true]);

        $this->assertSame('Janie', Callsign::firstWhere('callsign', 'KC1ABC')->spokenName());
    }

    public function test_callsign_can_be_corrected_keeping_position(): void
    {
        $net = $this->makeNet();
        $first = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABD'])->json('id');
        $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'W1XYZ']);

        $this->actingAs($this->nc)
            ->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$first}", ['callsign' => 'kc1abc', 'remarks' => 'mobile'])
            ->assertOk()->assertJson(['callsign' => 'KC1ABC', 'name' => 'Jane', 'remarks' => 'mobile']);

        $this->assertSame(['KC1ABC', 'W1XYZ'], $net->checkIns()->pluck('callsign')->all());

        // Can't change it to a call that's already in the net.
        $this->actingAs($this->nc)
            ->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$first}", ['callsign' => 'W1XYZ'])
            ->assertStatus(422);
    }

    public function test_correcting_a_callsign_replaces_all_looked_up_data(): void
    {
        $net = $this->makeNet();
        // The right call has bad data cached; a correction must not trust it.
        \App\Models\Callsign::create(['callsign' => 'KC1ABC', 'first_name' => 'Wrong', 'state' => 'ZZ', 'found' => true, 'looked_up_at' => now()]);
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABD'])->json('id');

        // Net control typed a name while the call was still wrong.
        $this->actingAs($this->nc)->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['name' => 'Bob'])->assertOk();
        $this->assertSame('Bob', \App\Models\Callsign::firstWhere('callsign', 'KC1ABD')->preferred_name);

        $this->actingAs($this->nc)
            ->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['callsign' => 'KC1ABC', 'name' => 'Bob', 'location' => 'Fairfield, CT'])
            ->assertOk()->assertJson(['callsign' => 'KC1ABC', 'name' => 'Jane', 'full_name' => 'Jane Doe', 'location' => 'Fairfield, CT', 'found' => true]);

        // The name typed against the wrong call doesn't stick to that station.
        $this->assertNull(\App\Models\Callsign::firstWhere('callsign', 'KC1ABD')->preferred_name);
    }

    public function test_refresh_looks_a_check_in_up_again(): void
    {
        $net = $this->makeNet();
        \App\Models\Callsign::create(['callsign' => 'W1XYZ', 'first_name' => 'Bogus', 'preferred_name' => 'Typo', 'found' => true, 'looked_up_at' => now()]);
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'W1XYZ'])
            ->assertJson(['name' => 'Typo'])->json('id');
        $this->actingAs($this->nc)->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['remarks' => 'portable'])->assertOk();

        $this->actingAs($this->nc)
            ->postJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}/refresh")
            ->assertOk()->assertJson(['id' => $id, 'name' => 'Jane', 'location' => 'Fairfield, CT', 'remarks' => 'portable']);

        $this->assertNull(\App\Models\Callsign::firstWhere('callsign', 'W1XYZ')->preferred_name);
        $this->assertSame(1, $net->checkIns()->count());
    }

    public function test_viewer_cannot_refresh_a_check_in(): void
    {
        $net = $this->makeNet();
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'W1XYZ'])->json('id');
        $viewer = \App\Models\User::factory()->inClub($this->club ?? \App\Models\Club::firstWhere('slug', 'gbarc'), 'viewer')->create();

        $this->actingAs($viewer)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}/refresh")->assertForbidden();
    }

    public function test_entries_on_closed_net_can_still_be_corrected(): void
    {
        $net = $this->makeNet();
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC'])->json('id');
        $this->actingAs($this->nc)->post("/clubs/gbarc/nets/{$net->id}/close");

        $this->actingAs($this->nc)->patchJson("/clubs/gbarc/nets/{$net->id}/check-ins/{$id}", ['location' => 'Easton, CT'])
            ->assertOk()->assertJson(['location' => 'Easton, CT']);
    }

    public function test_pdf_report(): void
    {
        $net = $this->makeNet(['notes' => 'Quiet night.']);
        $net->checkIns()->create(['callsign' => 'KC1ABC', 'name' => 'Jane', 'checked_in_at' => now()]);

        $response = $this->actingAs($this->nc)->get("/clubs/gbarc/nets/{$net->id}/report?download=1")->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('GBARC Net Report 2026-12-15.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_check_in_cannot_be_edited_through_another_net(): void
    {
        $a = $this->makeNet();
        $b = $this->makeNet();
        $id = $this->actingAs($this->nc)->postJson("/clubs/gbarc/nets/{$a->id}/check-ins", ['callsign' => 'KC1ABC'])->json('id');

        $this->actingAs($this->nc)->deleteJson("/clubs/gbarc/nets/{$b->id}/check-ins/{$id}")->assertNotFound();
    }

    public function test_viewer_can_look_but_not_log(): void
    {
        $viewer = User::factory()->inClub($this->club, 'viewer')->create();
        $net = $this->makeNet();

        $this->actingAs($viewer)->get("/clubs/gbarc/nets/{$net->id}")->assertOk()->assertDontSee('Next check-in');
        $this->actingAs($viewer)->postJson("/clubs/gbarc/nets/{$net->id}/check-ins", ['callsign' => 'KC1ABC'])->assertForbidden();
        $this->actingAs($viewer)->get('/clubs/gbarc/nets/create')->assertForbidden();
    }

    public function test_pages_render(): void
    {
        $net = $this->makeNet();
        $net->checkIns()->create(['callsign' => 'KC1ABC', 'name' => 'Jane', 'checked_in_at' => now()]);

        $this->actingAs($this->nc)->get('/clubs/gbarc')->assertOk()->assertSee('GBARC Weekly Net');
        $this->actingAs($this->nc)->get('/clubs/gbarc/nets')->assertOk()->assertSee('146.520 MHz');
        $this->actingAs($this->nc)->get('/clubs/gbarc/nets?q=KC1ABC')->assertOk()->assertSee('GBARC Weekly Net');
        $this->actingAs($this->nc)->get("/clubs/gbarc/nets/{$net->id}")->assertOk()->assertSee('Next check-in')->assertSee('KC1ABC');
        $this->actingAs($this->nc)->get("/clubs/gbarc/nets/{$net->id}/edit")->assertOk();
        $this->actingAs($this->nc)->get('/callsigns/KC1ABC')->assertOk()->assertJson(['found' => true, 'name' => 'Jane']);

        $csv = $this->actingAs($this->nc)->get("/clubs/gbarc/nets/{$net->id}/export")->assertOk()->streamedContent();
        $this->assertStringContainsString('KC1ABC,Jane', $csv);
    }

    public function test_close_net_stops_logging_ui(): void
    {
        $net = $this->makeNet();
        $this->actingAs($this->nc)->post("/clubs/gbarc/nets/{$net->id}/close")->assertRedirect();
        $this->actingAs($this->nc)->get("/clubs/gbarc/nets/{$net->id}")->assertOk()->assertDontSee('Next check-in')->assertSee('Reopen');
    }
}
