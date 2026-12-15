<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('clubs')->orderByDesc('is_active')->orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'clubs' => Club::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $user = User::create($data);
        $user->forceFill(['is_super_admin' => $request->boolean('is_super_admin')])->save();
        $this->syncClubRoles($request, $user);
        AuditLog::record('user_created', "Created account for {$user->email}");

        return redirect()->route('admin.users.index')->with('success', "Account created for {$user->name}. Give them their temporary password privately.");
    }

    public function edit(User $user)
    {
        $user->load('clubs');

        return view('admin.users.form', ['user' => $user, 'clubs' => Club::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        $superAdmin = $request->boolean('is_super_admin');
        if ($user->is($request->user())) {
            // Don't let an admin lock themselves out.
            $data['is_active'] = true;
            $superAdmin = true;
        }
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
        $user->forceFill(['is_super_admin' => $superAdmin])->save();
        $this->syncClubRoles($request, $user);
        AuditLog::record('user_updated', "Updated account {$user->email}".(isset($data['password']) ? ' (password reset)' : ''));

        return redirect()->route('admin.users.index')->with('success', "Saved {$user->name}.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');

        AuditLog::record('user_deleted', "Deleted account {$user->email}");
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Account deleted.');
    }

    public function resetTwoFactor(User $user)
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        AuditLog::record('2fa_reset', "Reset two-factor for {$user->email}");

        return back()->with('success', "Two-factor reset for {$user->name}. They'll set it up again at next sign-in.");
    }

    private function validated(Request $request, ?User $user): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'callsign' => ['nullable', 'string', 'max:16', 'regex:/^[A-Za-z0-9\/]+$/', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'clubs' => ['array'],
            'clubs.*' => ['nullable', new Enum(Role::class)],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults(), 'confirmed'],
        ]);
        $data['email'] = strtolower($data['email']);
        $data['callsign'] = filled($data['callsign'] ?? null) ? strtoupper($data['callsign']) : null;
        $data['is_active'] = $request->boolean('is_active');
        unset($data['clubs']);

        return $data;
    }

    /** clubs[club_id] = role, or empty for no access. */
    private function syncClubRoles(Request $request, User $user): void
    {
        $sync = collect($request->input('clubs', []))
            ->filter(fn ($role) => filled($role) && Role::tryFrom($role))
            ->mapWithKeys(fn ($role, $clubId) => [(int) $clubId => ['role' => $role]])
            ->filter(fn ($v, $clubId) => Club::whereKey($clubId)->exists());
        $user->clubs()->sync($sync->all());
    }
}
