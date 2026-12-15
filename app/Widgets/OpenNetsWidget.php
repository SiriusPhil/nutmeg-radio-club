<?php

namespace App\Widgets;

use App\Models\Net;
use App\Models\User;

class OpenNetsWidget extends Widget
{
    public function key(): string { return 'open-nets'; }
    public function name(): string { return 'Nets on the air'; }
    public function description(): string { return 'Nets in your clubs that are open for logging right now. Hidden when none are.'; }
    public function icon(): string { return 'radio'; }
    public function defaultSize(): string { return 'full'; }

    public function data(User $user, array $options): array
    {
        return ['nets' => Net::whereIn('club_id', $user->clubIds())->whereNull('closed_at')
            ->with('club')->withCount('checkIns')->latest('net_date')->take(5)->get()];
    }
}
