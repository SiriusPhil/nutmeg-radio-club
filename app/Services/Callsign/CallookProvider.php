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
            $response = Http::timeout(config('platform.lookup.timeout', 5))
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

    private function splitName(string $name): array
    {
        return NameFormatter::splitFull($name);
    }

    private function splitCityState(string $line): array
    {
        if (preg_match('/^(.*?),\s*([A-Z]{2})\b/', trim($line), $m)) {
            return [NameFormatter::title($m[1]), $m[2]];
        }

        return [NameFormatter::title($line), null];
    }
}
