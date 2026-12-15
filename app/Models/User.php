<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'callsign', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    public function clubs(): BelongsToMany
    {
        return $this->belongsToMany(Club::class)->withPivot('role')->withTimestamps()->orderBy('name');
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /** Clubs this person can open (platform admins see every club). */
    public function accessibleClubs(): Collection
    {
        return $this->isSuperAdmin()
            ? Club::where('is_active', true)->orderBy('name')->get()
            : $this->clubs()->where('is_active', true)->get();
    }

    /** This person's role in a club; platform admins act as club admins everywhere. */
    public function roleIn(Club $club): ?Role
    {
        if ($this->isSuperAdmin()) {
            return Role::Admin;
        }
        $role = $this->clubs()->where('clubs.id', $club->id)->first()?->pivot->role;

        return $role ? Role::tryFrom($role) : null;
    }

    public function canRunNetsIn(Club $club): bool
    {
        return in_array($this->roleIn($club), [Role::Admin, Role::NetControl], true);
    }

    public function isAdminOf(Club $club): bool
    {
        return $this->roleIn($club) === Role::Admin;
    }

    /** Roles in the config list must use 2FA ("admin" covers platform and club admins). */
    public function mustSetUpTwoFactor(): bool
    {
        return $this->requiresTwoFactor() && ! $this->hasEnabledTwoFactorAuthentication();
    }

    public function requiresTwoFactor(): bool
    {
        $required = config('platform.require_two_factor_for', []);
        if ($this->isSuperAdmin() && in_array('admin', $required, true)) {
            return true;
        }

        return $this->clubs()->wherePivotIn('role', $required)->exists();
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }
}
