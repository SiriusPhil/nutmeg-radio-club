<?php

namespace App\Widgets;

use App\Models\User;

class NoteWidget extends Widget
{
    public function key(): string { return 'note'; }
    public function name(): string { return 'Note'; }
    public function description(): string { return 'A note to yourself: reminders, a frequency list, anything.'; }
    public function icon(): string { return 'pencil'; }

    public function settings(User $user): array
    {
        return [
            'title' => ['type' => 'text', 'label' => 'Title', 'default' => ''],
            'text' => ['type' => 'textarea', 'label' => 'Note', 'default' => ''],
        ];
    }

    public function data(User $user, array $options): array
    {
        return [];
    }
}
