<?php

namespace App\Widgets;

use App\Models\User;

class BandConditionsWidget extends Widget
{
    public function key(): string { return 'band-conditions'; }
    public function name(): string { return 'Band conditions'; }
    public function description(): string { return 'Solar and HF propagation from N0NBH (hamqsl.com).'; }
    public function icon(): string { return 'radio'; }

    public function data(User $user, array $options): array
    {
        return [];
    }
}
