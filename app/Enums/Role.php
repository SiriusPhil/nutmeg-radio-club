<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case NetControl = 'net_control';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::NetControl => 'Net Control',
            self::Viewer => 'Viewer',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Everything, including managing user accounts.',
            self::NetControl => 'Create and run nets, log check-ins.',
            self::Viewer => 'Read-only access to nets and reports.',
        };
    }
}
