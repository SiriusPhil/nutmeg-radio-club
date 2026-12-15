<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Net extends Model
{
    public const MODES = [
        'FM', 'SSB', 'USB', 'LSB', 'AM', 'CW', 'DMR', 'D-STAR', 'C4FM / Fusion',
        'P25', 'NXDN', 'M17', 'EchoLink', 'AllStar', 'Digital (other)',
    ];

    protected $fillable = [
        'name', 'net_date', 'start_time', 'sponsor', 'net_control_callsign',
        'net_control_name', 'frequency', 'mode', 'repeater', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'net_date' => 'date',
            'frequency' => 'decimal:4',
            'closed_at' => 'datetime',
        ];
    }

    public function club(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(NetCheckIn::class)->orderBy('checked_in_at')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** 146.5200 -> "146.520" ; 3.9150 -> "3.915" */
    public function frequencyLabel(): string
    {
        $f = rtrim(rtrim(number_format((float) $this->frequency, 4, '.', ''), '0'), '.');
        if (! str_contains($f, '.')) {
            $f .= '.000';
        }
        [$whole, $dec] = explode('.', $f);

        return $whole.'.'.str_pad($dec, 3, '0').' MHz';
    }
}
