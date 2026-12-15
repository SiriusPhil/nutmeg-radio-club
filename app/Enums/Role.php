<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case NetControl = 'net_control';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Club admin',
            self::Editor => 'Editor',
            self::NetControl => 'Net Control',
            self::Viewer => 'Viewer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Runs the club here: nets, roster and who has access.',
            self::Editor => 'Writes the club\'s posts and events, and can run nets.',
            self::NetControl => 'Create and run nets, log check-ins.',
            self::Viewer => 'Read-only access to the club\'s nets and roster.',
        };
    }
}
