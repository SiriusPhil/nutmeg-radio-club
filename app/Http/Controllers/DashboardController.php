<?php

namespace App\Http\Controllers;

use App\Models\Net;
use App\Models\NetCheckIn;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $yearStart = now()->startOfYear();

        $stats = [
            'nets_this_year' => Net::where('net_date', '>=', $yearStart)->count(),
            'check_ins_this_year' => NetCheckIn::whereHas('net', fn ($q) => $q->where('net_date', '>=', $yearStart))->count(),
            'unique_operators' => NetCheckIn::whereHas('net', fn ($q) => $q->where('net_date', '>=', $yearStart))->distinct()->count('callsign'),
            'average_check_ins' => round((float) DB::table('nets')
                ->where('net_date', '>=', $yearStart)
                ->selectRaw('AVG((SELECT COUNT(*) FROM net_check_ins WHERE net_check_ins.net_id = nets.id)) AS a')
                ->value('a'), 1),
        ];

        $openNets = Net::whereNull('closed_at')->withCount('checkIns')->latest('net_date')->take(3)->get();
        $recentNets = Net::withCount('checkIns')->latest('net_date')->latest('id')->take(6)->get();

        $regulars = NetCheckIn::query()
            ->select('callsign', DB::raw('COUNT(*) AS total'), DB::raw('MAX(name) AS name'))
            ->whereHas('net', fn ($q) => $q->where('net_date', '>=', now()->subDays(90)))
            ->groupBy('callsign')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        return view('dashboard', compact('stats', 'openNets', 'recentNets', 'regulars'));
    }
}
