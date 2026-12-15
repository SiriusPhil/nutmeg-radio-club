<?php

namespace App\Http\Controllers\Clubs;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class ClubSettingsController extends Controller
{
    public function edit(Club $club)
    {
        $team = $club->users()->orderBy('name')->get();

        return view('clubs.settings', compact('club', 'team'));
    }

    public function update(Request $request, Club $club)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:32'],
            'callsign' => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9\/]+$/'],
            'website' => ['nullable', 'url', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['callsign'] = filled($data['callsign'] ?? null) ? strtoupper($data['callsign']) : null;
        $club->update($data);
        AuditLog::record('club_updated', "Updated club profile for {$club->short_name}");

        return back()->with('success', 'Club profile saved.');
    }

    /** Give someone access to this club; creates their account if they're new. */
    public function addPerson(Request $request, Club $club)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', new Enum(Role::class)],
            'name' => ['nullable', 'string', 'max:255'],
            'callsign' => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9\/]+$/'],
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
        ]);
        $email = strtolower($data['email']);
        $user = User::firstWhere('email', $email);

        if (! $user) {
            $request->validate([
                'name' => ['required'],
                'password' => ['required'],
                'callsign' => ['nullable', 'unique:users,callsign'],
            ], ['name.required' => 'This is a new person: enter their name.', 'password.required' => 'This is a new person: set a temporary password.']);

            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'callsign' => filled($data['callsign'] ?? null) ? strtoupper($data['callsign']) : null,
                'password' => $data['password'],
                'is_active' => true,
            ]);
            AuditLog::record('user_created', "Created account for {$email} via {$club->short_name}");
        }

        if ($club->users()->whereKey($user->id)->exists()) {
            return back()->withErrors(['email' => "{$user->name} already has access to {$club->short_name}."])->withInput();
        }

        $club->users()->attach($user->id, ['role' => $data['role']]);
        AuditLog::record('club_access', "Gave {$user->email} ".Role::from($data['role'])->label()." access to {$club->short_name}");

        return back()->with('success', "{$user->name} now has access to {$club->short_name}.");
    }

    public function changeRole(Request $request, Club $club, User $user)
    {
        $data = $request->validate(['role' => ['required', new Enum(Role::class)]]);
        $this->guardLastAdmin($club, $user, $data['role']);

        $club->users()->updateExistingPivot($user->id, ['role' => $data['role']]);
        AuditLog::record('club_access', "Changed {$user->email} to ".Role::from($data['role'])->label()." in {$club->short_name}");

        return back()->with('success', "Updated {$user->name}.");
    }

    public function removePerson(Club $club, User $user)
    {
        $this->guardLastAdmin($club, $user, null);

        $club->users()->detach($user->id);
        AuditLog::record('club_access', "Removed {$user->email} from {$club->short_name}");

        return back()->with('success', "{$user->name} no longer has access to {$club->short_name}.");
    }

    private function guardLastAdmin(Club $club, User $user, ?string $newRole): void
    {
        $isAdmin = $club->admins()->whereKey($user->id)->exists();
        if ($isAdmin && $newRole !== Role::Admin->value && $club->admins()->count() === 1) {
            abort(back()->withErrors(['team' => "{$club->short_name} needs at least one club admin."]));
        }
    }
}
