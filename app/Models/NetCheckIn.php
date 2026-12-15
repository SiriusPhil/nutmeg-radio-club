<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetCheckIn extends Model
{
    protected $fillable = [
        'callsign', 'name', 'location', 'remarks', 'acknowledged', 'checked_in_at', 'logged_by',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged' => 'boolean',
            'checked_in_at' => 'datetime',
        ];
    }

    /** Check-ins for a base callsign, also matching W1ABC/M, VE3/W1ABC etc. */
    public function scopeForCallsign(Builder $query, string $base): void
    {
        $query->where(fn ($q) => $q->where('callsign', $base)
            ->orWhere('callsign', 'like', $base.'/%')
            ->orWhere('callsign', 'like', '%/'.$base)
            ->orWhere('callsign', 'like', '%/'.$base.'/%'));
    }

    public function net(): BelongsTo
    {
        return $this->belongsTo(Net::class);
    }
}
