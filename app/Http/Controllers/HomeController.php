<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Platform home: the clubs this person belongs to. */
class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $clubs = $user->accessibleClubs()->loadCount([
            'members' => fn ($q) => $q->where('status', 'active'),
            'nets' => fn ($q) => $q->where('net_date', '>=', now()->startOfYear()),
        ]);

        // One club and nothing else to do here: go straight to it.
        if ($clubs->count() === 1 && ! $user->isSuperAdmin()) {
            return redirect()->route('club.dashboard', $clubs->first());
        }

        $openNets = \App\Models\Net::whereIn('club_id', $clubs->pluck('id'))
            ->whereNull('closed_at')->with('club')->withCount('checkIns')
            ->latest('net_date')->take(5)->get();

        return view('home', compact('clubs', 'openNets'));
    }
}
