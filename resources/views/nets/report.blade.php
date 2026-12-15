@php
    $times = $net->checkIns->pluck('checked_in_at')->filter();
    $first = $times->min();
    $last = $times->max();
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $club->short_name }} Net Report · {{ $net->net_date->format('M j, Y') }}</title>
<style>
    @page { margin: 0.6in 0.6in 0.75in; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #141c31; margin: 0; }
    .band { background: #0b1120; color: #fff; padding: 18px 22px; border-radius: 6px; }
    .band .club { font-size: 9pt; letter-spacing: 2px; text-transform: uppercase; color: #f0aaaa; }
    .band h1 { margin: 4px 0 2px; font-size: 20pt; }
    .band .sub { color: #a8b6d3; font-size: 10pt; }
    table { width: 100%; border-collapse: collapse; }
    .details { margin-top: 16px; }
    .details td { padding: 5px 8px; vertical-align: top; width: 25%; }
    .details .k { color: #566b98; font-size: 8pt; text-transform: uppercase; letter-spacing: 1px; }
    .details .v { font-size: 10.5pt; font-weight: bold; }
    .stats { margin-top: 12px; }
    .stats td { width: 25%; padding: 0 6px; }
    .stat { border: 1px solid #cfd7e8; border-radius: 6px; padding: 10px 12px; }
    .stat .n { font-size: 18pt; font-weight: bold; color: #bf2a2a; }
    .stat .l { font-size: 8pt; color: #566b98; text-transform: uppercase; letter-spacing: 1px; }
    h2 { font-size: 11pt; margin: 20px 0 6px; color: #364465; text-transform: uppercase; letter-spacing: 1px; }
    .log th { background: #f4f6fb; color: #566b98; font-size: 8pt; text-transform: uppercase; letter-spacing: 1px; text-align: left; padding: 6px 8px; border-bottom: 1px solid #cfd7e8; }
    .log td { padding: 6px 8px; border-bottom: 1px solid #e8ecf5; }
    .log tr:nth-child(even) td { background: #fafbfd; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-weight: bold; }
    .muted { color: #7a8db6; }
    .badge { font-size: 7pt; background: #fbe5e5; color: #a02121; padding: 1px 5px; border-radius: 8px; }
    .notes { border-left: 3px solid #d63c3c; padding: 6px 12px; background: #fdf3f3; white-space: pre-line; }
    .footer { position: fixed; bottom: -0.45in; left: 0; right: 0; font-size: 7.5pt; color: #7a8db6; }
    .footer .r { float: right; }
</style>
</head>
<body>
    <div class="footer">
        {{ $club->name }} · {{ config('platform.name') }} · Generated {{ now()->format('M j, Y g:i a') }} by {{ $generatedBy->name }}{{ $generatedBy->callsign ? ' ('.$generatedBy->callsign.')' : '' }}
    </div>

    <div class="band">
        <table><tr>
            <td style="vertical-align: middle">
                <div class="club">{{ $club->name }}@if($club->callsign) · {{ $club->callsign }}@endif</div>
                <h1>Net Report</h1>
                <div class="sub">{{ $net->name }} · {{ $net->net_date->format('l, F j, Y') }}</div>
            </td>
            <td style="width: 130px; text-align: right; vertical-align: middle">
                <img src="{{ public_path('images/nutmeg-logo-360.png') }}" style="width: 120px" alt="">
            </td>
        </tr></table>
    </div>

    <table class="details">
        <tr>
            <td><div class="k">Date</div><div class="v">{{ $net->net_date->format('M j, Y') }}</div></td>
            <td><div class="k">Start time</div><div class="v">{{ $net->start_time ? \Illuminate\Support\Carbon::parse($net->start_time)->format('g:i a') : '—' }}</div></td>
            <td><div class="k">Frequency</div><div class="v">{{ $net->frequencyLabel() }}</div></td>
            <td><div class="k">Mode</div><div class="v">{{ $net->mode }}</div></td>
        </tr>
        <tr>
            <td><div class="k">Sponsor</div><div class="v">{{ $net->sponsor }}</div></td>
            <td colspan="2"><div class="k">Net control</div><div class="v">{{ trim(($net->net_control_callsign ?? '').' '.($net->net_control_name ?? '')) ?: '—' }}</div></td>
            <td><div class="k">Repeater</div><div class="v">{{ $net->repeater ?: '—' }}</div></td>
        </tr>
    </table>

    <table class="stats">
        <tr>
            <td><div class="stat"><div class="n">{{ $rows->count() }}</div><div class="l">Check-ins</div></div></td>
            <td><div class="stat"><div class="n">{{ $rows->whereNotNull('member')->count() }}</div><div class="l">Club members</div></div></td>
            <td><div class="stat"><div class="n">{{ $firstTimers }}</div><div class="l">First-time check-ins</div></div></td>
            <td><div class="stat"><div class="n">{{ $first ? $first->format('g:i').'–'.$last->format('g:i a') : '—' }}</div><div class="l">Check-in window</div></div></td>
        </tr>
    </table>

    <h2>Check-ins</h2>
    <table class="log">
        <thead>
            <tr><th style="width:5%">#</th><th style="width:10%">Time</th><th style="width:16%">Callsign</th><th style="width:27%">Name</th><th style="width:20%">Location</th><th>Remarks</th></tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $r)
                <tr>
                    <td class="muted">{{ $i + 1 }}</td>
                    <td>{{ $r['time'] }}</td>
                    <td class="mono">{{ $r['callsign'] }}</td>
                    <td>{{ $r['full_name'] && $r['full_name'] !== $r['name'] ? $r['full_name'] : ($r['name'] ?? '—') }}@if($r['member']) <span class="badge" style="background:#d1fae5;color:#047857">Member</span>@endif @if($r['first_time']) <span class="badge">First</span>@endif</td>
                    <td>{{ $r['location'] }}</td>
                    <td>{{ $r['remarks'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted" style="text-align:center; padding:20px">No check-ins were logged.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($net->notes)
        <h2>Notes</h2>
        <div class="notes">{{ $net->notes }}</div>
    @endif

</body>
</html>
