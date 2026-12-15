<?php

namespace App\Models;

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

    public function net(): BelongsTo
    {
        return $this->belongsTo(Net::class);
    }
}
