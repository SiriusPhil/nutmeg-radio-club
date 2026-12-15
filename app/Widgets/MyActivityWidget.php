<?php

namespace App\Widgets;

use App\Models\NetCheckIn;
use App\Models\User;
use App\Services\Callsign\CallsignLookup;

class MyActivityWidget extends Widget
{
    public function key(): string { return 'my-activity'; }
    public function name(): string { return 'My net activity'; }
    public function description(): string { return 'Your own check-ins, by your callsign.'; }
    public function icon(): string { return 'activity'; }

    public function data(User $user, array $options): array
    {
        if (! $user->callsign) {
            return ['call' => null];
        }
        $base = CallsignLookup::baseCall($user->callsign);
        $q = fn () => NetCheckIn::query()->forCallsign($base);

        return [
            'call' => $base,
            'thisYear' => $q()->whereHas('net', fn ($n) => $n->where('net_date', '>=', now()->startOfYear()))->count(),
            'total' => $q()->count(),
            'last' => $q()->with('net.club')->latest('checked_in_at')->first(),
        ];
    }
}
