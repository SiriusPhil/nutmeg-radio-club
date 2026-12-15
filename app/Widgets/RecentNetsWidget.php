<?php

namespace App\Widgets;

use App\Models\Net;
use App\Models\User;

class RecentNetsWidget extends Widget
{
    public function key(): string { return 'recent-nets'; }
    public function name(): string { return 'Recent nets'; }
    public function description(): string { return 'The latest nets in your clubs and how many checked in.'; }
    public function icon(): string { return 'radio'; }

    public function settings(User $user): array
    {
        return ['count' => ['type' => 'number', 'label' => 'How many', 'default' => 6, 'min' => 1, 'max' => 20]];
    }

    public function data(User $user, array $options): array
    {
        return ['nets' => Net::whereIn('club_id', $user->clubIds())->with('club')->withCount('checkIns')
            ->latest('net_date')->latest('id')->take($options['count'])->get()];
    }
}
