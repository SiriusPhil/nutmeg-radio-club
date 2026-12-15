<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Callsign extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'found' => 'boolean',
            'looked_up_at' => 'datetime',
        ];
    }

    /** The name to say on the air: preferred > nickname > first name. */
    public function spokenName(): ?string
    {
        return $this->preferred_name ?: $this->nickname ?: $this->first_name;
    }

    public function fullName(): ?string
    {
        $name = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

        return $name !== '' ? $name : null;
    }

    public function location(): ?string
    {
        $parts = array_filter([$this->city, $this->state]);
        if ($parts === [] && $this->country) {
            return $this->country;
        }

        return $parts ? implode(', ', $parts) : null;
    }

    public function isStale(): bool
    {
        $days = (int) config('platform.lookup.cache_days', 90);

        return ! $this->looked_up_at || $this->looked_up_at->lt(now()->subDays($days));
    }
}
