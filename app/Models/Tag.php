<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /** Ids for a comma-separated list of tag names, making new ones. */
    public static function idsFor(?string $list): array
    {
        return collect(explode(',', (string) $list))
            ->map(fn ($t) => trim(preg_replace('/\s+/', ' ', $t)))
            ->filter(fn ($t) => $t !== '' && Str::slug($t) !== '')
            ->unique(fn ($t) => Str::slug($t))
            ->take(15)
            ->map(fn ($t) => static::firstOrCreate(['slug' => Str::slug($t)], ['name' => Str::limit($t, 50, '')])->id)
            ->values()->all();
    }
}
