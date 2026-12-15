<?php

namespace App\Http\Controllers\Nets;

use App\Http\Controllers\Controller;
use App\Models\Callsign;
use App\Models\Net;
use App\Models\NetCheckIn;
use App\Services\Callsign\CallsignLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NetCheckInController extends Controller
{
    public function store(Request $request, Net $net, CallsignLookup $lookup): JsonResponse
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

    public function update(Request $request, Net $net, NetCheckIn $checkIn): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'remarks' => ['sometimes', 'nullable', 'string', 'max:500'],
            'acknowledged' => ['sometimes', 'boolean'],
        ]);

        $checkIn->update($data);

        // A name typed by net control is how this person goes by: remember it.
        if (array_key_exists('name', $data) && filled($data['name'])) {
            Callsign::updateOrCreate(
                ['callsign' => CallsignLookup::baseCall($checkIn->callsign)],
                ['preferred_name' => $data['name']],
            );
        }

        return response()->json(self::present($checkIn->fresh(), $net));
    }

    public function destroy(Net $net, NetCheckIn $checkIn): JsonResponse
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
            ->where(fn ($q) => $q->where('callsign', $base)
                ->orWhere('callsign', 'like', $base.'/%')
                ->orWhere('callsign', 'like', '%/'.$base)
                ->orWhere('callsign', 'like', '%/'.$base.'/%'))
            ->count();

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
        ];
    }
}
