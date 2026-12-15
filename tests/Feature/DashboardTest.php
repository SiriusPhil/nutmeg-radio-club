<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\DashboardWidget;
use App\Models\User;
use App\Widgets\WidgetRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->inClub(Club::firstWhere('slug', 'gbarc'), 'viewer')->create(['callsign' => 'W1ME']);
    }

    public function test_first_visit_gets_the_standard_layout(): void
    {
        $this->actingAs($this->user)->get('/dashboard')->assertOk()->assertSee('Upcoming events')->assertSee('My clubs');
        $this->assertSame(
            array_column(WidgetRegistry::BUILT_IN_LAYOUT, 0),
            $this->user->dashboardWidgets()->pluck('widget')->all(),
        );
    }

    public function test_every_widget_renders(): void
    {
        $this->actingAs($this->user)->get('/dashboard');
        foreach (array_keys(WidgetRegistry::all()) as $key) {
            $this->actingAs($this->user)->postJson('/dashboard/widgets', ['widget' => $key])
                ->assertCreated()->assertJsonPath('widget', $key)
                ->assertJsonPath('html', fn ($html) => ! str_contains($html, "couldn't load"));
        }
        $this->actingAs($this->user)->get('/dashboard')->assertOk();
    }

    public function test_add_resize_configure_reorder_remove(): void
    {
        $this->actingAs($this->user)->get('/dashboard');
        $id = $this->actingAs($this->user)->postJson('/dashboard/widgets', ['widget' => 'note'])->json('id');

        $this->actingAs($this->user)->patchJson("/dashboard/widgets/{$id}", ['size' => 'half'])->assertJsonPath('size', 'half');
        $this->actingAs($this->user)->patchJson("/dashboard/widgets/{$id}", ['settings' => ['title' => 'Repeaters', 'text' => '<b>147.300</b> +PL 77', 'junk' => 'x']])
            ->assertOk()->assertJsonPath('html', fn ($h) => str_contains($h, 'Repeaters') && str_contains($h, '&lt;b&gt;147.300'));
        $this->assertSame(['title' => 'Repeaters', 'text' => '<b>147.300</b> +PL 77'], DashboardWidget::find($id)->settings);

        $order = $this->user->dashboardWidgets()->pluck('id')->reverse()->values()->all();
        $this->actingAs($this->user)->putJson('/dashboard/widgets/order', ['order' => $order])->assertOk();
        $this->assertSame($order, $this->user->dashboardWidgets()->pluck('id')->all());

        $this->actingAs($this->user)->deleteJson("/dashboard/widgets/{$id}")->assertOk();
        $this->assertNull(DashboardWidget::find($id));
    }

    public function test_cannot_touch_someone_elses_widgets(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->get('/dashboard');
        $theirs = $other->dashboardWidgets()->first();

        $this->actingAs($this->user)->patchJson("/dashboard/widgets/{$theirs->id}", ['size' => 'full'])->assertNotFound();
        $this->actingAs($this->user)->deleteJson("/dashboard/widgets/{$theirs->id}")->assertNotFound();
    }

    public function test_platform_admin_sets_the_default_and_people_can_reset_to_it(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();
        $this->actingAs($admin)->get('/dashboard');
        $admin->dashboardWidgets()->delete();
        $this->actingAs($admin)->postJson('/dashboard/widgets', ['widget' => 'clock']);
        $this->actingAs($admin)->postJson('/dashboard/widgets', ['widget' => 'band-conditions']);
        $this->actingAs($admin)->post('/dashboard/save-default')->assertRedirect('/dashboard');

        $this->actingAs($this->user)->post('/dashboard/save-default')->assertForbidden();
        $this->actingAs($this->user)->post('/dashboard/reset')->assertRedirect('/dashboard');
        $this->assertSame(['clock', 'band-conditions'], $this->user->dashboardWidgets()->pluck('widget')->all());
    }
}
