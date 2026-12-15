<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private User $editor;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 1, 4)->setTime(9, 0));
        $this->club = Club::firstWhere('slug', 'gbarc');
        $this->editor = User::factory()->inClub($this->club, 'editor')->create();
        $this->member = User::factory()->inClub($this->club, 'viewer')->create();
    }

    private function eventData(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Monthly meeting',
            'scope_id' => (string) $this->club->id,
            'category' => 'meeting',
            'start_date' => '2027-01-12',
            'start_time' => '19:30',
            'end_time' => '21:00',
            'visibility' => 'members',
            'is_published' => 1,
            'location_name' => 'Fairfield Library',
            'on_air' => '146.520 FM',
            'description' => '<p>Agenda</p><script>x</script>',
        ];
    }

    public function test_editor_adds_an_event_members_see_it(): void
    {
        $this->actingAs($this->editor)->post('/events', $this->eventData())->assertRedirect('/events/monthly-meeting-2027-01-12');
        $event = Event::first();
        $this->assertSame('2027-01-12 19:30', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-01-12 21:00', $event->ends_at->format('Y-m-d H:i'));
        $this->assertStringNotContainsString('script', $event->description);

        $this->actingAs($this->member)->get('/events/monthly-meeting-2027-01-12')->assertOk()->assertSee('Fairfield Library')->assertSee('146.520 FM');
        $this->actingAs($this->member)->getJson('/events/feed?start=2027-01-01&end=2027-02-01')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Monthly meeting');
        $this->actingAs($this->member)->get('/events/create')->assertForbidden();
    }

    public function test_recurring_event_second_tuesday(): void
    {
        $this->actingAs($this->editor)->post('/events', $this->eventData([
            'repeat' => ['freq' => 'monthly', 'interval' => 1, 'monthly_mode' => 'nth', 'ends' => 'count', 'count' => 6],
        ]))->assertRedirect();

        $dates = Event::orderBy('starts_at')->get()->map(fn ($e) => $e->starts_at->format('Y-m-d H:i'))->all();
        $this->assertSame(['2027-01-12 19:30', '2027-02-09 19:30', '2027-03-09 19:30', '2027-04-13 19:30', '2027-05-11 19:30', '2027-06-08 19:30'], $dates);
        $this->assertSame(1, Event::distinct()->count('series_id'));
        $this->assertSame(6, Event::distinct()->count('slug'));
    }

    public function test_edit_this_and_following_and_delete_one(): void
    {
        $this->actingAs($this->editor)->post('/events', $this->eventData([
            'repeat' => ['freq' => 'weekly', 'interval' => 1, 'weekdays' => [2], 'ends' => 'count', 'count' => 4],
        ]));
        $events = Event::orderBy('starts_at')->get();
        $third = $events[2];

        // Move the location from the 3rd date on.
        $this->actingAs($this->editor)->put("/events/{$third->slug}", $this->eventData([
            'start_date' => $third->starts_at->toDateString(), 'location_name' => 'Club shack', 'scope' => 'following',
            'repeat' => ['freq' => 'weekly', 'interval' => 1, 'weekdays' => [2], 'ends' => 'count', 'count' => 4],
        ]))->assertRedirect();
        $locations = Event::orderBy('starts_at')->pluck('location_name')->all();
        $this->assertSame(['Fairfield Library', 'Fairfield Library', 'Club shack', 'Club shack'], $locations);

        // Delete only the 2nd date.
        $this->actingAs($this->editor)->delete("/events/{$events[1]->slug}", ['scope' => 'this'])->assertRedirect('/events');
        $this->assertSame(3, Event::count());

        // Cancel one date only.
        $first = Event::orderBy('starts_at')->first();
        $this->actingAs($this->editor)->put("/events/{$first->slug}", $this->eventData(['start_date' => '2027-01-12', 'is_cancelled' => 1, 'scope' => 'this']));
        $this->assertSame(1, Event::where('is_cancelled', true)->count());
    }

    public function test_rsvp_with_capacity(): void
    {
        $this->actingAs($this->editor)->post('/events', $this->eventData(['rsvp_enabled' => 1, 'capacity' => 3]));
        $event = Event::first();

        $this->actingAs($this->member)->post("/events/{$event->slug}/rsvp", ['response' => 'going', 'guests' => 1])->assertSessionHasNoErrors();
        $this->assertSame(2, $event->goingCount());
        $this->actingAs($this->editor)->post("/events/{$event->slug}/rsvp", ['response' => 'going', 'guests' => 1])->assertSessionHasErrors('response');
        $this->actingAs($this->editor)->post("/events/{$event->slug}/rsvp", ['response' => 'going'])->assertSessionHasNoErrors();
        $this->assertTrue($event->isFull());
        // Changing your own reply doesn't count you twice.
        $this->actingAs($this->member)->post("/events/{$event->slug}/rsvp", ['response' => 'going', 'guests' => 1])->assertSessionHasNoErrors();
    }

    public function test_ics_download_and_private_feed(): void
    {
        $this->actingAs($this->editor)->post('/events', $this->eventData());
        $event = Event::first();

        $ics = $this->actingAs($this->member)->get("/events/{$event->slug}/ics")->assertOk()->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('DTSTART:20270113T003000Z', $ics);

        $this->actingAs($this->member)->get('/calendar/subscribe')->assertOk();
        $token = $this->member->fresh()->calendar_token;
        $this->assertSame(40, strlen($token));
        auth()->logout();
        $this->get("/calendar/{$token}.ics")->assertOk()->assertSee('Monthly meeting');
        $this->get('/calendar/'.str_repeat('x', 40).'.ics')->assertNotFound();
    }

    public function test_club_only_events_and_drafts_stay_hidden(): void
    {
        $other = Club::factory()->create(['slug' => 'other']);
        $outsider = User::factory()->inClub($other, 'viewer')->create();
        $this->actingAs($this->editor)->post('/events', $this->eventData(['title' => 'Board meeting', 'visibility' => 'club']));
        $this->actingAs($this->editor)->post('/events', $this->eventData(['title' => 'Draft social', 'is_published' => 0]));

        $feed = fn ($u) => collect($this->actingAs($u)->getJson('/events/feed?start=2027-01-01&end=2027-02-01')->json())->pluck('title')->all();
        $editorSees = $feed($this->editor);
        sort($editorSees);
        $this->assertSame(['Board meeting', 'Draft social'], $editorSees);
        $this->assertSame(['Board meeting'], $feed($this->member));
        $this->assertSame([], $feed($outsider));
    }

    public function test_calendar_page_renders(): void
    {
        $this->actingAs($this->member)->get('/events')->assertOk()->assertSee('eventCalendar', false);
        $this->actingAs($this->editor)->get('/events/create')->assertOk()->assertSee('Repeats');
    }
}
