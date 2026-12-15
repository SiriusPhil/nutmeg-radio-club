<?php

namespace App\Widgets;

use App\Models\DashboardWidget;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The widgets people can put on their home page, and the default layout. */
class WidgetRegistry
{
    public const WIDGETS = [
        WelcomeWidget::class,
        PostsWidget::class,
        FeaturedPostWidget::class,
        UpcomingEventsWidget::class,
        MiniCalendarWidget::class,
        OpenNetsWidget::class,
        RecentNetsWidget::class,
        MyClubsWidget::class,
        MyActivityWidget::class,
        ClockWidget::class,
        BandConditionsWidget::class,
        QuickLinksWidget::class,
        NoteWidget::class,
    ];

    /** Used until a platform admin saves a default layout. */
    public const BUILT_IN_LAYOUT = [
        ['welcome', 'full'],
        ['open-nets', 'full'],
        ['featured-post', 'two-thirds'],
        ['upcoming-events', 'third'],
        ['posts', 'two-thirds'],
        ['mini-calendar', 'third'],
        ['my-clubs', 'two-thirds'],
        ['clock', 'third'],
    ];

    /** @return array<string, Widget> */
    public static function all(): array
    {
        static $all;

        return $all ??= collect(self::WIDGETS)->map(fn ($c) => new $c)->keyBy(fn (Widget $w) => $w->key())->all();
    }

    public static function get(string $key): ?Widget
    {
        return self::all()[$key] ?? null;
    }

    /** This person's widgets, made from the default layout the first time. */
    public static function layoutFor(User $user)
    {
        if (! $user->dashboardWidgets()->exists()) {
            self::copyDefaultTo($user);
        }

        return $user->dashboardWidgets()->get()->filter(fn ($w) => $w->definition()?->availableTo($user))->values();
    }

    public static function copyDefaultTo(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->dashboardWidgets()->delete();
            $default = DashboardWidget::whereNull('user_id')->orderBy('position')->get();
            $rows = $default->isNotEmpty()
                ? $default->map(fn ($w) => [$w->widget, $w->size, $w->settings])
                : collect(self::BUILT_IN_LAYOUT)->map(fn ($r) => [$r[0], $r[1], null]);

            foreach ($rows->values() as $i => [$key, $size, $settings]) {
                if (self::get($key)) {
                    $user->dashboardWidgets()->create(['widget' => $key, 'size' => $size, 'position' => $i, 'settings' => $settings]);
                }
            }
        });
    }

    /** A platform admin's layout becomes everyone's starting point. */
    public static function saveAsDefault(User $from): void
    {
        DB::transaction(function () use ($from) {
            DashboardWidget::whereNull('user_id')->delete();
            foreach ($from->dashboardWidgets()->get() as $w) {
                DashboardWidget::create(['user_id' => null, 'widget' => $w->widget, 'size' => $w->size, 'position' => $w->position, 'settings' => $w->settings]);
            }
        });
    }
}
