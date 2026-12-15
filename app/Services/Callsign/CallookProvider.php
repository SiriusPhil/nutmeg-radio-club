<?php

namespace App\Services\Callsign;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * callook.info: free lookups of US (FCC) licenses. No key required.
 */
class CallookProvider implements LookupProvider
{
    public function key(): string
    {
        return 'callook';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function lookup(string $callsign): ?LookupResult
    {
        try {
            $response = Http::timeout(config('gbarc.lookup.timeout', 5))
                ->acceptJson()
                ->get(rtrim(config('services.callook.url'), '/').'/'.rawurlencode($callsign).'/json');
        } catch (ConnectionException $e) {
            throw new LookupException('callook.info unreachable: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new LookupException('callook.info HTTP '.$response->status());
        }

        $data = $response->json();
        if (($data['status'] ?? null) !== 'VALID') {
            return null;
        }

        [$first, $last] = $this->splitName((string) ($data['name'] ?? ''));
        [$city, $state] = $this->splitCityState((string) ($data['address']['line2'] ?? ''));

        return new LookupResult(
            callsign: strtoupper($data['current']['callsign'] ?? $callsign),
            firstName: $first,
            lastName: $last,
            city: $city,
            state: $state,
            country: 'United States',
            grid: $data['location']['gridsquare'] ?? null,
            licenseClass: $data['current']['operClass'] ?? null,
            source: 'callook',
        );
    }

    /** Handles "JOHN A DOE" and "DOE, JOHN A". Club calls keep their full name. */
    private function splitName(string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return [null, null];
        }
        if (str_contains($name, ',')) {
            [$last, $rest] = array_map('trim', explode(',', $name, 2));

            return [NameFormatter::firstWord(NameFormatter::title($rest)), NameFormatter::title($last)];
        }
        $parts = preg_split('/\s+/', $name);
        if (count($parts) === 1) {
            return [NameFormatter::title($parts[0]), null];
        }
        $last = array_pop($parts);
        if (preg_match('/^(JR|SR|II|III|IV)\.?$/i', $last) && count($parts) > 1) {
            $last = array_pop($parts).' '.$last;
        }

        return [NameFormatter::title($parts[0]), NameFormatter::title($last)];
    }

    private function splitCityState(string $line): array
    {
        if (preg_match('/^(.*?),\s*([A-Z]{2})\b/', trim($line), $m)) {
            return [NameFormatter::title($m[1]), $m[2]];
        }

        return [NameFormatter::title($line), null];
    }
}
