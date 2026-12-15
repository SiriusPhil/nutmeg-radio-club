<?php

namespace App\Widgets;

use App\Models\User;

class WelcomeWidget extends Widget
{
    public function key(): string { return 'welcome'; }
    public function name(): string { return 'Welcome'; }
    public function description(): string { return 'Greeting, today\'s date and quick actions.'; }
    public function icon(): string { return 'home'; }
    public function defaultSize(): string { return 'full'; }

    public function data(User $user, array $options): array
    {
        $hour = now()->hour;

        return [
            'greeting' => $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'),
            'firstName' => explode(' ', trim($user->name))[0],
            'canPublish' => $user->isSuperAdmin() || $user->publishableClubs()->isNotEmpty(),
            'netClub' => $user->accessibleClubs()->first(fn ($c) => $user->canRunNetsIn($c)),
        ];
    }
}
