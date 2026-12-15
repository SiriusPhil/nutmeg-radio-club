<?php

namespace App\Models;

use App\Support\Events\Recurrence;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The repeat rule of a recurring event. Each occurrence is its own Event row. */
class EventSeries extends Model
{
    protected $table = 'event_series';

    protected $fillable = ['freq', 'interval', 'weekdays', 'monthly_mode', 'until', 'count'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'until' => 'date', 'interval' => 'integer', 'count' => 'integer'];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'series_id')->orderBy('starts_at');
    }

    public function describe(?Event $first = null): string
    {
        return Recurrence::describe($this->toRule(), $first?->starts_at);
    }

    public function toRule(): array
    {
        return [
            'freq' => $this->freq, 'interval' => $this->interval, 'weekdays' => $this->weekdays ?? [],
            'monthly_mode' => $this->monthly_mode, 'until' => $this->until?->toDateString(), 'count' => $this->count,
        ];
    }
}
