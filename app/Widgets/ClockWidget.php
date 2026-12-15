<?php

namespace App\Widgets;

use App\Models\User;

class ClockWidget extends Widget
{
    public function key(): string { return 'clock'; }
    public function name(): string { return 'Clock'; }
    public function description(): string { return 'Local time and UTC, for logging.'; }
    public function icon(): string { return 'activity'; }

    public function data(User $user, array $options): array
    {
        return [];
    }
}
