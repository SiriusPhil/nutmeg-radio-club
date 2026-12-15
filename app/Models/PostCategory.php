<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PostCategory extends Model
{
    public const COLORS = ['slate', 'red', 'amber', 'emerald', 'sky', 'violet', 'pink', 'orange'];

    protected $fillable = ['name', 'slug', 'color', 'sort_order'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'category_id');
    }

    public static function findOrMake(string $name): self
    {
        $name = trim($name);
        $slug = Str::slug($name) ?: 'category';

        return static::firstOrCreate(['slug' => $slug], [
            'name' => Str::limit($name, 60, ''),
            'color' => self::COLORS[crc32($slug) % count(self::COLORS)],
            'sort_order' => (int) static::max('sort_order') + 10,
        ]);
    }

    /** Tailwind classes for the category badge. */
    public function badgeClass(): string
    {
        return match ($this->color) {
            'red' => 'bg-red-100 text-red-700',
            'amber' => 'bg-amber-100 text-amber-800',
            'emerald' => 'bg-emerald-100 text-emerald-700',
            'sky' => 'bg-sky-100 text-sky-700',
            'violet' => 'bg-violet-100 text-violet-700',
            'pink' => 'bg-pink-100 text-pink-700',
            'orange' => 'bg-orange-100 text-orange-700',
            default => 'bg-slate-100 text-slate-700',
        };
    }
}
