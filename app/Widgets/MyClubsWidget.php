<?php

namespace App\Widgets;

use App\Models\User;

class MyClubsWidget extends Widget
{
    public function key(): string { return 'my-clubs'; }
    public function name(): string { return 'My clubs'; }
    public function description(): string { return 'Your clubs with member and net counts.'; }
    public function icon(): string { return 'users'; }
    public function defaultSize(): string { return 'two-thirds'; }

    public function data(User $user, array $options): array
    {
        return ['clubs' => $user->accessibleClubs()->loadCount([
            'members' => fn ($q) => $q->where('status', 'active'),
            'nets' => fn ($q) => $q->where('net_date', '>=', now()->startOfYear()),
        ])];
    }
}
