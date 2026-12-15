<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use App\Support\Html;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasAudience, SoftDeletes;

    protected $fillable = [
        'club_id', 'series_id', 'author_id', 'title', 'slug', 'category', 'summary', 'description',
        'starts_at', 'ends_at', 'all_day', 'location_name', 'address', 'online_url', 'on_air', 'contact',
        'cover_image', 'visibility', 'is_published', 'is_cancelled', 'rsvp_enabled', 'capacity', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'all_day' => 'boolean',
            'is_published' => 'boolean',
            'is_cancelled' => 'boolean',
            'rsvp_enabled' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(EventSeries::class, 'series_id');
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Events that overlap [from, to). */
    public function scopeBetween(Builder $query, Carbon $from, Carbon $to): void
    {
        $query->where('starts_at', '<', $to)
            ->where(fn ($q) => $q->where(fn ($w) => $w->whereNull('ends_at')->where('starts_at', '>=', $from))
                ->orWhere('ends_at', '>=', $from));
    }

    /** Not over yet. */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('starts_at', '>=', now()->startOfDay())->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }

    public function canBeSeenBy(?User $user): bool
    {
        if ($this->canBeManagedBy($user)) {
            return true;
        }

        return $this->is_published && $this->audienceOk($user);
    }

    private function audienceOk(?User $user): bool
    {
        if ($this->visibility === 'public') {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin() || $this->visibility === 'members' || ! $this->club_id
            || in_array($this->club_id, $user->clubIds(), true);
    }

    public function categoryLabel(): string
    {
        return config("events.categories.{$this->category}.label", Str::headline($this->category));
    }

    public function color(): string
    {
        return config("events.categories.{$this->category}.color", '#475569');
    }

    /** The end, or the start for events with no end (an hour long in calendars). */
    public function effectiveEnd(): Carbon
    {
        return $this->ends_at && $this->ends_at->gt($this->starts_at) ? $this->ends_at : $this->starts_at->copy()->addHour();
    }

    /** "Tue, Jan 14 · 7:30 – 9:00 pm" */
    public function whenLabel(bool $withDate = true): string
    {
        $s = $this->starts_at;
        $e = $this->ends_at;
        $date = $withDate ? $s->format('D, M j') : '';
        if ($this->all_day) {
            $multi = $e && ! $e->isSameDay($s);

            return trim($date.($multi ? ' – '.$e->format('D, M j') : '').' · All day', ' ·');
        }
        $time = $s->format('g:i a');
        if ($e && $e->gt($s)) {
            $time .= $e->isSameDay($s) ? ' – '.$e->format('g:i a') : ' – '.$e->format('D, M j g:i a');
        }

        return trim($date.' · '.$time, ' ·');
    }

    public function locationLabel(): ?string
    {
        return collect([$this->location_name, $this->address])->filter()->implode(', ') ?: null;
    }

    public function mapUrl(): ?string
    {
        $where = $this->address ?: $this->location_name;

        return $where ? 'https://maps.apple.com/?q='.rawurlencode($where) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? asset('storage/'.$this->cover_image) : null;
    }

    public function summaryText(int $length = 180): string
    {
        return $this->summary ?: Str::limit(Html::text($this->description), $length);
    }

    public function goingCount(): int
    {
        return (int) $this->rsvps()->where('response', 'going')->selectRaw('count(*) + coalesce(sum(guests), 0) as n')->value('n');
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->goingCount() >= $this->capacity;
    }

    public static function uniqueSlug(string $title, Carbon $start, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'event', 180, '').'-'.$start->format('Y-m-d');
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
