<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Platform admins: add and manage affiliated clubs. */
class ClubController extends Controller
{
    public function index()
    {
        $clubs = Club::withCount(['users', 'nets', 'members'])->orderBy('name')->get();

        return view('admin.clubs.index', compact('clubs'));
    }

    public function create()
    {
        return view('admin.clubs.create', ['club' => new Club(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:32'],
            'slug' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('clubs', 'slug')],
            'callsign' => ['nullable', 'string', 'max:16'],
            'city' => ['nullable', 'string', 'max:80'],
            'website' => ['nullable', 'url', 'max:255'],
            'admin_email' => ['nullable', 'email', Rule::exists('users', 'email')],
        ], ['admin_email.exists' => 'No account has that email yet. Create the club first, then add them from its settings.']);

        $data['slug'] = Str::slug(($data['slug'] ?? null) ?: $data['short_name']);
        if (Club::where('slug', $data['slug'])->exists()) {
            return back()->withErrors(['slug' => "The web address \"{$data['slug']}\" is taken."])->withInput();
        }
        $data['callsign'] = filled($data['callsign'] ?? null) ? strtoupper($data['callsign']) : null;
        $adminEmail = $data['admin_email'] ?? null;

        unset($data['admin_email']);
        $club = Club::create($data);
        if (filled($adminEmail)) {
            $club->users()->attach(User::firstWhere('email', strtolower($adminEmail))->id, ['role' => Role::Admin->value]);
        }
        AuditLog::record('club_created', "Added club {$club->name}");

        return redirect()->route('club.settings.edit', $club)->with('success', "{$club->short_name} is on the platform. Add its team below.");
    }

    public function toggle(Club $club)
    {
        $club->update(['is_active' => ! $club->is_active]);
        AuditLog::record('club_updated', ($club->is_active ? 'Reactivated' : 'Deactivated')." club {$club->short_name}");

        return back()->with('success', "{$club->short_name} is now ".($club->is_active ? 'active.' : 'inactive. Its people can no longer open it.'));
    }
}
