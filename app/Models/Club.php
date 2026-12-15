<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = ['name', 'short_name', 'slug', 'callsign', 'website', 'city', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function nets(): HasMany
    {
        return $this->hasMany(Net::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', Role::Admin->value);
    }
}
