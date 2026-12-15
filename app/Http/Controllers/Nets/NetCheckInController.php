<?php

namespace App\Http\Controllers\Nets;

use App\Http\Controllers\Controller;
use App\Models\Callsign;
use App\Models\Club;
use App\Models\Member;
use App\Models\Net;
use App\Models\NetCheckIn;
use App\Services\Callsign\CallsignLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NetCheckInController extends Controller
{
    public function store(Request $request, Club $club, Net $net, CallsignLookup $lookup): JsonResponse
    {
        $request->validate(['callsign' => ['required', 'string', 'max:16']]);
        $call = CallsignLookup::normalize($request->input('callsign'));

        if (! CallsignLookup::isValid($call)) {
            return response()->json(['message' => "\"{$call}\" doesn't look like a valid callsign."], 422);
        }

        $existing = $net->checkIns()->where('callsign', $call)->first();
        if ($existing) {
            return response()->json(['duplicate' => true] + self::present($existing, $net), 200);
        }

        $record = $lookup->find($call);

        $checkIn = $net->checkIns()->create([
            'callsign' => $call,
            'name' => $record->spokenName(),
            'location' => $record->location(),
            'checked_in_at' => now(),
            'logged_by' => $request->user()->id,
        ]);

        return response()->json(['duplicate' => false] + self::present($checkIn, $net, $record), 201);
    }

    public function update(Request $request, Club $club, Net $net, NetCheckIn $checkIn, CallsignLookup $lookup): JsonResponse
    {
        $data = $request->validate([
            'callsign' => ['sometimes', 'required', 'string', 'max:16'],
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:500'],
            'acknowledged' => ['sometimes', 'boolean'],
        ]);

        $nameTyped = array_key_exists('name', $data) && filled($data['name']) && $data['name'] !== $checkIn->name;

        // Correcting a mis-typed callsign: look the new one up, keep the position.
        if (array_key_exists('callsign', $data)) {
            $call = CallsignLookup::normalize($data['callsign']);
            if (! CallsignLookup::isValid($call)) {
                return response()->json(['message' => "\"{$call}\" doesn't look like a valid callsign."], 422);
            }
            if ($net->checkIns()->where('callsign', $call)->whereKeyNot($checkIn->id)->exists()) {
                return response()->json(['message' => "{$call} is already checked in to this net."], 422);
            }
            $data['callsign'] = $call;

            if ($call !== $checkIn->callsign) {
                $this->forgetNameFromWrongCall($checkIn);
                // A correction deserves fresh data, not whatever was cached.
                $record = $lookup->find($call, refresh: true);
                // Use the looked-up name/location unless new ones were typed too.
                if (! $nameTyped) {
                    $data['name'] = $record->spokenName();
                }
                if (! array_key_exists('location', $data) || $data['location'] === $checkIn->location) {
                    $data['location'] = $record->location();
                }
            }
        }

        $checkIn->update($data);

        // A name typed by net control is how this person goes by: remember it.
        if ($nameTyped) {
            Callsign::updateOrCreate(
                ['callsign' => CallsignLookup::baseCall($checkIn->callsign)],
                ['preferred_name' => $data['name']],
            );
        }

        return response()->json(self::present($checkIn->fresh(), $net));
    }

    /**
     * Look this check-in up again from QRZ / callook and replace the name and
     * location it recorded. Forgets any nickname saved for the call, so the
     * station's real first name comes back.
     */
    public function refresh(Club $club, Net $net, NetCheckIn $checkIn, CallsignLookup $lookup): JsonResponse
    {
        $base = CallsignLookup::baseCall($checkIn->callsign);
        Callsign::where('callsign', $base)->update(['preferred_name' => null]);

        $record = $lookup->find($checkIn->callsign, refresh: true);

        $checkIn->update([
            'name' => $record->spokenName(),
            'location' => $record->location(),
        ]);

        return response()->json(self::present($checkIn->fresh(), $net, $record));
    }

    /**
     * When the callsign on a check-in was wrong, a name typed against it was
     * saved as that other station's nickname. Undo that, unless the other
     * station has really checked in elsewhere under that name.
     */
    private function forgetNameFromWrongCall(NetCheckIn $checkIn): void
    {
        $oldBase = CallsignLookup::baseCall($checkIn->callsign);
        $cached = Callsign::firstWhere('callsign', $oldBase);
        if (! $cached?->preferred_name || $cached->preferred_name !== $checkIn->name) {
            return;
        }
        $usedElsewhere = NetCheckIn::query()->forCallsign($oldBase)
            ->whereKeyNot($checkIn->id)->where('name', $cached->preferred_name)->exists();
        if (! $usedElsewhere) {
            $cached->update(['preferred_name' => null]);
        }
    }

    public function destroy(Club $club, Net $net, NetCheckIn $checkIn): JsonResponse
    {
        $checkIn->delete();

        return response()->json(['deleted' => true]);
    }

    /** Shape a check-in for the live log. */
    public static function present(NetCheckIn $checkIn, Net $net, ?Callsign $record = null): array
    {
        $base = CallsignLookup::baseCall($checkIn->callsign);
        $record ??= Callsign::firstWhere('callsign', $base);

        $prior = NetCheckIn::query()
            ->where('net_id', '!=', $net->id)
            ->whereHas('net', fn ($q) => $q->where('club_id', $net->club_id))
            ->forCallsign($base)
            ->count();
        $member = Member::where('club_id', $net->club_id)->firstWhere('callsign', $base);

        return [
            'id' => $checkIn->id,
            'callsign' => $checkIn->callsign,
            'name' => $checkIn->name,
            'full_name' => $record?->fullName(),
            'location' => $checkIn->location,
            'remarks' => $checkIn->remarks,
            'license_class' => $record?->license_class,
            'acknowledged' => $checkIn->acknowledged,
            'time' => $checkIn->checked_in_at->format('H:i'),
            'found' => (bool) ($record?->found ?? false),
            'source' => $record?->source,
            'prior_check_ins' => $prior,
            'first_time' => $prior === 0,
            'member' => $member ? [
                'id' => $member->id,
                'active' => $member->isActive(),
                'type' => $member->membership_type,
                'url' => route('members.show', ['club' => $net->club->slug, 'member' => $member]),
            ] : null,
        ];
    }
}
