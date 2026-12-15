<?php

namespace App\Widgets;

use App\Models\Event;
use App\Models\User;

class MiniCalendarWidget extends Widget
{
    public function key(): string { return 'mini-calendar'; }
    public function name(): string { return 'Month at a glance'; }
    public function description(): string { return 'This month, with a dot on each day that has events.'; }
    public function icon(): string { return 'calendar'; }

    public function data(User $user, array $options): array
    {
        $month = now()->startOfMonth();
        $gridStart = $month->copy()->startOfWeek(\Carbon\Carbon::SUNDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SATURDAY);

        $events = Event::published()->visibleTo($user)->between($gridStart, $gridEnd->copy()->addSecond())->orderBy('starts_at')->get();
        $byDay = [];
        foreach ($events as $e) {
            for ($d = $e->starts_at->copy()->startOfDay(); $d->lte(($e->ends_at ?? $e->starts_at)) && $d->lte($gridEnd); $d->addDay()) {
                $byDay[$d->toDateString()][] = $e;
            }
        }

        return compact('month', 'gridStart', 'gridEnd', 'byDay');
    }
}
