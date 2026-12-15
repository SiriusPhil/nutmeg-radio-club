<?php

namespace App\Http\Controllers\Clubs;

use App\Http\Controllers\Controller;
use App\Models\Club;

use App\Models\Net;
use App\Models\NetCheckIn;
use Illuminate\Support\Facades\DB;

class ClubDashboardController extends Controller
{
    public function __invoke(Club $club)
    {
        $yearStart = now()->startOfYear();

        $stats = [
            'nets_this_year' => $club->nets()->where('net_date', '>=', $yearStart)->count(),
            'check_ins_this_year' => NetCheckIn::whereHas('net', fn ($q) => $q->where('club_id', $club->id)->where('net_date', '>=', $yearStart))->count(),
            'unique_operators' => NetCheckIn::whereHas('net', fn ($q) => $q->where('club_id', $club->id)->where('net_date', '>=', $yearStart))->distinct()->count('callsign'),
            'members' => $club->members()->where('status', 'active')->count(),
            'average_check_ins' => round((float) DB::table('nets')
                ->where('club_id', $club->id)
                ->where('net_date', '>=', $yearStart)
                ->selectRaw('AVG((SELECT COUNT(*) FROM net_check_ins WHERE net_check_ins.net_id = nets.id)) AS a')
                ->value('a'), 1),
        ];

        $openNets = $club->nets()->whereNull('closed_at')->withCount('checkIns')->latest('net_date')->take(3)->get();
        $recentNets = $club->nets()->withCount('checkIns')->latest('net_date')->latest('id')->take(6)->get();

        $regulars = NetCheckIn::query()
            ->select('callsign', DB::raw('COUNT(*) AS total'), DB::raw('MAX(name) AS name'))
            ->whereHas('net', fn ($q) => $q->where('club_id', $club->id)->where('net_date', '>=', now()->subDays(90)))
            ->groupBy('callsign')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $memberCalls = $club->members()->pluck('callsign')->flip();

        return view('clubs.dashboard', compact('club', 'stats', 'openNets', 'recentNets', 'regulars', 'memberCalls'));
    }
}
