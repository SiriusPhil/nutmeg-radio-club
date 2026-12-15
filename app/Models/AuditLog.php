<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'club_id', 'event', 'description', 'ip_address', 'user_agent'];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $event, ?string $description = null, ?int $userId = null): self
    {
        $request = request();

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'club_id' => app()->bound('currentClub') ? app('currentClub')->id : null,
            'event' => $event,
            'description' => $description ? mb_substr($description, 0, 255) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }
}
