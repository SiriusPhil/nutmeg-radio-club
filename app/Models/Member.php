<?php

namespace App\Models;

use App\Services\Callsign\CallsignLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    public const TYPES = ['Full', 'Family', 'Life', 'Honorary', 'Associate', 'Student'];

    public const STATUSES = ['active' => 'Active', 'lapsed' => 'Lapsed'];

    protected $fillable = [
        'callsign', 'first_name', 'last_name', 'email', 'phone', 'city', 'state',
        'license_class', 'membership_type', 'status', 'member_since',
        'dues_paid_through', 'arrl_member', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'member_since' => 'date',
            'dues_paid_through' => 'date',
            'arrl_member' => 'boolean',
        ];
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: $this->callsign;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function duesCurrent(): ?bool
    {
        return $this->dues_paid_through ? $this->dues_paid_through->endOfDay()->isFuture() : null;
    }

    /** All check-ins by this member's callsign, including /M, /P etc. */
    public function club(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function checkIns(): Builder
    {
        return NetCheckIn::query()->forCallsign($this->callsign);
    }

    /** Find the member for a (possibly portable) callsign. */
    public static function forCallsign(string $callsign): ?self
    {
        return static::firstWhere('callsign', CallsignLookup::baseCall($callsign));
    }
}
