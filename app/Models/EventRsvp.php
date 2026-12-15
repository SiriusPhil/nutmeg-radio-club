<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRsvp extends Model
{
    public const RESPONSES = ['going' => 'Going', 'maybe' => 'Maybe', 'no' => "Can't go"];

    protected $fillable = ['event_id', 'user_id', 'response', 'guests', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
