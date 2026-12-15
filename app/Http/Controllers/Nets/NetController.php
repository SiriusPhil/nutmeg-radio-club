<?php

namespace App\Http\Controllers\Nets;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\Net;
use App\Services\Callsign\CallsignLookup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NetController extends Controller
{
    public function index(Request $request, Club $club)
    {
        $search = trim((string) $request->query('q'));

        $nets = $club->nets()
            ->withCount('checkIns')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sponsor', 'like', "%{$search}%")
                        ->orWhere('net_control_callsign', 'like', "%{$search}%")
                        ->orWhereHas('checkIns', fn ($c) => $c->where('callsign', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('net_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('nets.index', compact('nets', 'search'));
    }

    public function create(Request $request, Club $club)
    {
        $last = $club->nets()->latest('net_date')->latest('id')->first();

        // Pre-fill from the most recent net, since most nets repeat weekly.
        $net = new Net([
            'name' => $last?->name ?? $club->short_name.' Weekly Net',
            'net_date' => now()->toDateString(),
            'start_time' => $last?->start_time ? substr($last->start_time, 0, 5) : '20:00',
            'sponsor' => $last?->sponsor ?? $club->short_name,
            'net_control_callsign' => $request->user()->callsign,
            'net_control_name' => $request->user()->callsign ? $request->user()->name : null,
            'frequency' => $last?->frequency,
            'mode' => $last?->mode ?? 'FM',
            'repeater' => $last?->repeater,
        ]);

        return view('nets.form', ['net' => $net, 'previous' => $last]);
    }

    public function store(Request $request, Club $club, CallsignLookup $lookup)
    {
        $net = new Net($this->validated($request, $lookup));
        $net->club_id = $club->id;
        $net->created_by = $request->user()->id;
        $net->save();

        AuditLog::record('net_created', "Created net #{$net->id} {$net->name} ({$net->net_date->toDateString()})");

        return redirect()->route('nets.show', $net)->with('success', 'Net created. Start logging check-ins below.');
    }

    public function show(Club $club, Net $net)
    {
        $net->load(['checkIns', 'creator']);

        return view('nets.show', [
            'net' => $net,
            'checkIns' => $net->checkIns->map(fn ($c) => NetCheckInController::present($c, $net))->values(),
        ]);
    }

    public function edit(Club $club, Net $net)
    {
        return view('nets.form', ['net' => $net, 'previous' => null]);
    }

    public function update(Request $request, Club $club, Net $net, CallsignLookup $lookup)
    {
        $net->update($this->validated($request, $lookup));
        AuditLog::record('net_updated', "Updated net #{$net->id} {$net->name}");

        return redirect()->route('nets.show', $net)->with('success', 'Net details saved.');
    }

    public function destroy(Club $club, Net $net)
    {
        AuditLog::record('net_deleted', "Deleted net #{$net->id} {$net->name} ({$net->net_date->toDateString()}) with {$net->checkIns()->count()} check-ins");
        $net->delete();

        return redirect()->route('nets.index')->with('success', 'Net deleted.');
    }

    public function close(Club $club, Net $net)
    {
        $net->forceFill(['closed_at' => now()])->save();

        return redirect()->route('nets.show', $net)->with('success', 'Net closed. 73!');
    }

    public function reopen(Club $club, Net $net)
    {
        $net->forceFill(['closed_at' => null])->save();

        return redirect()->route('nets.show', $net)->with('success', 'Net reopened.');
    }

    public function export(Club $club, Net $net): StreamedResponse
    {
        $filename = sprintf('net-%s-%d.csv', $net->net_date->toDateString(), $net->id);

        return response()->streamDownload(function () use ($net) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Net', $net->name]);
            fputcsv($out, ['Date', $net->net_date->toDateString(), 'Start', $net->start_time]);
            fputcsv($out, ['Sponsor', $net->sponsor]);
            fputcsv($out, ['Net control', trim($net->net_control_callsign.' '.$net->net_control_name)]);
            fputcsv($out, ['Frequency', $net->frequencyLabel(), 'Mode', $net->mode]);
            fputcsv($out, []);
            fputcsv($out, ['#', 'Callsign', 'Name', 'Location', 'Time', 'Remarks']);
            foreach ($net->checkIns as $i => $c) {
                fputcsv($out, [$i + 1, $c->callsign, $c->name, $c->location, $c->checked_in_at->format('H:i'), $c->remarks]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** Printable PDF report of a net, to send to whoever needs it. */
    public function report(Request $request, Club $club, Net $net)
    {
        $net->load('checkIns');
        $rows = $net->checkIns->map(fn ($c) => NetCheckInController::present($c, $net));

        $pdf = Pdf::loadView('nets.report', [
            'net' => $net,
            'rows' => $rows,
            'firstTimers' => $rows->where('first_time', true)->count(),
            'generatedBy' => $request->user(),
            'club' => $club,
        ])->setPaper('letter');

        $filename = sprintf('%s Net Report %s.pdf', $club->short_name, $net->net_date->toDateString());

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    private function validated(Request $request, CallsignLookup $lookup): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'net_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'sponsor' => ['required', 'string', 'max:120'],
            'net_control_callsign' => ['nullable', 'string', 'max:16'],
            'net_control_name' => ['nullable', 'string', 'max:120'],
            'frequency' => ['required', 'numeric', 'min:0.1', 'max:300000'],
            'mode' => ['required', 'string', Rule::in(Net::MODES)],
            'repeater' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (filled($data['net_control_callsign'] ?? null)) {
            if (! CallsignLookup::isValid($data['net_control_callsign'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'net_control_callsign' => 'That doesn\'t look like a valid callsign.',
                ]);
            }
            $data['net_control_callsign'] = CallsignLookup::normalize($data['net_control_callsign']);
            if (blank($data['net_control_name'] ?? null)) {
                $data['net_control_name'] = $lookup->find($data['net_control_callsign'])->fullName();
            }
        }

        return $data;
    }
}
