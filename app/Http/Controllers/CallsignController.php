<?php

namespace App\Http\Controllers;

use App\Services\Callsign\CallsignLookup;
use Illuminate\Http\JsonResponse;

class CallsignController extends Controller
{
    /** Live preview while typing a callsign. */
    public function show(string $callsign, CallsignLookup $lookup): JsonResponse
    {
        if (! CallsignLookup::isValid($callsign)) {
            return response()->json(['valid' => false], 422);
        }

        $record = $lookup->find($callsign);

        return response()->json([
            'valid' => true,
            'callsign' => CallsignLookup::normalize($callsign),
            'found' => $record->found,
            'name' => $record->spokenName(),
            'full_name' => $record->fullName(),
            'location' => $record->location(),
            'license_class' => $record->license_class,
            'source' => $record->source,
        ]);
    }
}
