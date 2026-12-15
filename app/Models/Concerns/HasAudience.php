<?php

namespace App\Models\Concerns;

use App\Models\Club;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Posts and events belong to a club, or to the whole platform (club_id null),
 * and say who may read them:
 *   public  – anyone (the public website, when it comes)
 *   members – anyone signed in to the platform
 *   club    – people in that club
 */
trait HasAudience
{
    public const VISIBILITIES = [
        'members' => 'All Nutmeg members',
        'club' => 'Club members only',
        'public' => 'Public (anyone)',
    ];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if (! $user) {
            $query->where('visibility', 'public');

            return;
        }
        if ($user->isSuperAdmin()) {
            return;
        }
        $clubIds = $user->clubIds();
        $query->where(fn ($q) => $q
            ->whereIn('visibility', ['public', 'members'])
            ->orWhereNull('club_id')
            ->orWhereIn('club_id', $clubIds));
    }

    /** Only things from these clubs; 'statewide' in the list means club_id null. */
    public function scopeFromScopes(Builder $query, array $scopes): void
    {
        if (! $scopes) {
            return;
        }
        $ids = array_values(array_filter($scopes, fn ($s) => $s !== 'statewide'));
        $query->where(function ($q) use ($scopes, $ids) {
            if ($ids) {
                $q->whereIn('club_id', $ids);
            }
            if (in_array('statewide', $scopes, true)) {
                $q->orWhereNull('club_id');
            }
        });
    }

    public function canBeSeenBy(?User $user): bool
    {
        if ($this->visibility === 'public') {
            return true;
        }
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin() || $this->visibility === 'members' || ! $this->club_id) {
            return true;
        }

        return in_array($this->club_id, $user->clubIds(), true);
    }

    /** Club admins and editors manage everything in their club; platform admins everything. */
    public function canBeManagedBy(?User $user): bool
    {
        return $user !== null && $user->canPublishFor($this->club);
    }

    public function scopeLabel(): string
    {
        return $this->club?->short_name ?? config('platform.short_name');
    }

    public function visibilityLabel(): string
    {
        return self::VISIBILITIES[$this->visibility] ?? $this->visibility;
    }
}
