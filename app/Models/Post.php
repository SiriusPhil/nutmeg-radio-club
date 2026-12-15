<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasAudience, SoftDeletes;

    protected $fillable = [
        'club_id', 'author_id', 'category_id', 'title', 'slug', 'excerpt', 'body', 'cover_image',
        'status', 'visibility', 'published_at', 'expires_at', 'is_pinned', 'is_featured',
        'allow_comments', 'reading_minutes', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_pinned' => 'boolean',
            'is_featured' => 'boolean',
            'allow_comments' => 'boolean',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class)->latest('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Live: published, its time has come, not expired. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published')
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Pinned first, then newest. */
    public function scopeFeedOrder(Builder $query): void
    {
        $query->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at?->lte(now())
            && (! $this->expires_at || $this->expires_at->gt(now()));
    }

    public function state(): string
    {
        return match (true) {
            $this->status !== 'published' => 'draft',
            $this->published_at?->isFuture() => 'scheduled',
            $this->expires_at && $this->expires_at->lte(now()) => 'expired',
            default => 'published',
        };
    }

    public function stateBadge(): array
    {
        return match ($this->state()) {
            'draft' => ['Draft', 'bg-ink-100 text-ink-600'],
            'scheduled' => ['Scheduled '.$this->published_at->format('M j, g:i a'), 'bg-sky-100 text-sky-700'],
            'expired' => ['Expired', 'bg-amber-100 text-amber-800'],
            default => ['Published', 'bg-emerald-100 text-emerald-700'],
        };
    }

    public function canBeSeenBy(?User $user): bool
    {
        if ($this->canBeManagedBy($user) || ($user && $user->id === $this->author_id)) {
            return true;
        }

        return $this->isLive() && $this->audienceAllows($user);
    }

    private function audienceAllows(?User $user): bool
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

    public function coverUrl(): ?string
    {
        return $this->cover_image ? asset('storage/'.$this->cover_image) : null;
    }

    /** The excerpt, or the start of the text. */
    public function summary(int $length = 220): string
    {
        return $this->excerpt ?: Str::limit(Html::text($this->body), $length);
    }

    public static function readingMinutes(?string $html): int
    {
        return max(1, (int) ceil(str_word_count(Html::text($html)) / 220));
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'post', 200, '');
        $slug = $base;
        for ($i = 2; static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
