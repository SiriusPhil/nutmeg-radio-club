<?php

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\Member;
use App\Models\NetCheckIn;
use App\Services\Callsign\CallsignLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(Request $request, Club $club)
    {
        $search = trim((string) $request->query('q'));
        $status = $request->query('status', 'active');
        $yearAgo = now()->subYear()->toDateString();

        $members = $club->members()
            ->when(in_array($status, array_keys(Member::STATUSES), true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('callsign', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('callsign')
            ->paginate(50)->withQueryString();

        // Net activity per member, in one query.
        $activity = $this->activityFor($club, $members->pluck('callsign')->all(), $yearAgo);

        $counts = $club->members()->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status');

        return view('members.index', compact('members', 'search', 'status', 'activity', 'counts'));
    }

    public function create(Request $request, Club $club, CallsignLookup $lookup)
    {
        $member = new Member(['membership_type' => 'Full', 'status' => 'active', 'member_since' => now()]);

        if ($call = $request->query('callsign')) {
            $member->fill($this->fromLookup($lookup, $call));
        }

        return view('members.form', compact('member'));
    }

    public function store(Request $request, Club $club)
    {
        $member = new Member($this->validated($request, $club));
        $member->club_id = $club->id;
        $member->added_by = $request->user()->id;
        $member->save();
        AuditLog::record('member_added', "Added member {$member->callsign} {$member->fullName()}");

        return redirect()->route('members.show', $member)->with('success', "{$member->fullName()} added to the member list.");
    }

    /** One-click "make this check-in a member" from the net screen. */
    public function quickAdd(Request $request, Club $club, CallsignLookup $lookup): JsonResponse
    {
        $request->validate(['callsign' => ['required', 'string', 'max:16']]);
        if (! CallsignLookup::isValid($request->input('callsign'))) {
            return response()->json(['message' => 'That doesn\'t look like a valid callsign.'], 422);
        }
        $base = CallsignLookup::baseCall($request->input('callsign'));

        $member = $club->members()->firstWhere('callsign', $base);
        $created = false;
        if (! $member) {
            $member = new Member($this->fromLookup($lookup, $base) + [
                'membership_type' => 'Full', 'status' => 'active', 'member_since' => now(),
            ]);
            $member->club_id = $club->id;
            $member->added_by = $request->user()->id;
            $member->save();
            $created = true;
            AuditLog::record('member_added', "Added member {$member->callsign} {$member->fullName()} from a net check-in");
        }

        return response()->json([
            'created' => $created,
            'member' => [
                'id' => $member->id,
                'active' => $member->isActive(),
                'type' => $member->membership_type,
                'url' => route('members.show', $member),
            ],
            'message' => $created ? "{$member->callsign} added as a member." : "{$member->callsign} is already a member.",
        ], $created ? 201 : 200);
    }

    public function show(Club $club, Member $member)
    {
        $checkIns = $member->checkIns()->with('net')->get()
            ->sortByDesc(fn ($c) => $c->net->net_date->format('Y-m-d').$c->checked_in_at->format('His'))
            ->values();

        $stats = [
            'total' => $checkIns->count(),
            'this_year' => $checkIns->filter(fn ($c) => $c->net->net_date->isCurrentYear())->count(),
            'last_90' => $checkIns->filter(fn ($c) => $c->net->net_date->gte(now()->subDays(90)))->count(),
            'first' => $checkIns->last()?->net->net_date,
            'last' => $checkIns->first()?->net->net_date,
            'as_net_control' => $club->nets()->where('net_control_callsign', $member->callsign)->count(),
        ];

        return view('members.show', compact('member', 'checkIns', 'stats'));
    }

    public function edit(Club $club, Member $member)
    {
        return view('members.form', compact('member'));
    }

    public function update(Request $request, Club $club, Member $member)
    {
        $member->update($this->validated($request, $club, $member));
        AuditLog::record('member_updated', "Updated member {$member->callsign}");

        return redirect()->route('members.show', $member)->with('success', 'Member saved.');
    }

    public function destroy(Club $club, Member $member)
    {
        AuditLog::record('member_deleted', "Removed member {$member->callsign} {$member->fullName()}");
        $member->delete();

        return redirect()->route('members.index')->with('success', 'Member removed. Their net check-ins are kept.');
    }

    /** @return array<string, array{total:int, year:int, last:?string}> */
    private function activityFor(Club $club, array $callsigns, string $since): array
    {
        $out = [];
        foreach ($callsigns as $call) {
            $out[$call] = ['total' => 0, 'year' => 0, 'last' => null];
        }
        if ($callsigns === []) {
            return $out;
        }

        $rows = NetCheckIn::query()
            ->join('nets', 'nets.id', '=', 'net_check_ins.net_id')
            ->where('nets.club_id', $club->id)
            ->where(function ($q) use ($callsigns) {
                foreach ($callsigns as $c) {
                    $q->orWhere(fn ($w) => $w->forCallsign($c));
                }
            })
            ->get(['net_check_ins.callsign', 'nets.net_date']);

        foreach ($rows as $row) {
            $base = CallsignLookup::baseCall($row->callsign);
            if (! isset($out[$base])) {
                continue;
            }
            $date = substr((string) $row->net_date, 0, 10);
            $out[$base]['total']++;
            if ($date >= $since) {
                $out[$base]['year']++;
            }
            if ($date > ($out[$base]['last'] ?? '')) {
                $out[$base]['last'] = $date;
            }
        }

        return $out;
    }

    private function fromLookup(CallsignLookup $lookup, string $call): array
    {
        $base = CallsignLookup::baseCall($call);
        $record = $lookup->find($base);

        return [
            'callsign' => $base,
            'first_name' => $record->preferred_name ?: $record->first_name,
            'last_name' => $record->last_name,
            'city' => $record->city,
            'state' => $record->state,
            'license_class' => $record->license_class,
        ];
    }

    private function validated(Request $request, Club $club, ?Member $member = null): array
    {
        $data = $request->validate([
            'callsign' => ['required', 'string', 'max:16'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:64'],
            'license_class' => ['nullable', 'string', 'max:32'],
            'membership_type' => ['required', Rule::in(Member::TYPES)],
            'status' => ['required', Rule::in(array_keys(Member::STATUSES))],
            'member_since' => ['nullable', 'date'],
            'dues_paid_through' => ['nullable', 'date'],
            'arrl_member' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! CallsignLookup::isValid($data['callsign'])) {
            throw ValidationException::withMessages(['callsign' => 'That doesn\'t look like a valid callsign.']);
        }
        $data['callsign'] = CallsignLookup::baseCall($data['callsign']);
        if ($club->members()->where('callsign', $data['callsign'])->when($member, fn ($q) => $q->whereKeyNot($member->id))->exists()) {
            throw ValidationException::withMessages(['callsign' => "{$data['callsign']} is already on the member list."]);
        }
        $data['arrl_member'] = $request->boolean('arrl_member');

        return $data;
    }
}
