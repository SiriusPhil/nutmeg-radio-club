<?php

namespace App\Services\Callsign;

use App\Models\Callsign;
use Illuminate\Support\Facades\Log;

/**
 * Looks up a callsign: local cache first, then each configured provider
 * (QRZ XML, then callook.info). Every answer is saved locally so the next
 * time that station checks in the name shows with no network call.
 */
class CallsignLookup
{
    private const NOT_FOUND_RETRY_DAYS = 7;

    /** @param  LookupProvider[]  $providers */
    public function __construct(private array $providers) {}

    /**
     * Clean up what was typed: "w1abc/m " -> "W1ABC/M".
     */
    public static function normalize(string $input): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9\/]/', '', $input));
    }

    /**
     * The licensed base call: "VE3/W1ABC/P" -> "W1ABC".
     */
    public static function baseCall(string $callsign): string
    {
        $callsign = self::normalize($callsign);
        $parts = array_values(array_filter(explode('/', $callsign), fn ($p) => self::looksLikeCall($p)));
        if ($parts === []) {
            return $callsign;
        }
        usort($parts, fn ($a, $b) => strlen($b) <=> strlen($a));

        return $parts[0];
    }

    public static function looksLikeCall(string $value): bool
    {
        return (bool) preg_match('/^[A-Z0-9]{1,3}[0-9][A-Z0-9]{0,4}[A-Z]$/', $value);
    }

    public static function isValid(string $input): bool
    {
        $call = self::normalize($input);

        return strlen($call) <= 16 && self::looksLikeCall(self::baseCall($call));
    }

    /**
     * @param  bool  $refresh  ignore the cache and ask the providers again
     */
    public function find(string $input, bool $refresh = false): Callsign
    {
        $call = self::baseCall($input);
        $cached = Callsign::firstWhere('callsign', $call);

        if ($cached && ! $refresh && ! $this->needsRefresh($cached)) {
            return $cached;
        }

        $failed = false;
        foreach ($this->providers as $provider) {
            if (! $provider->isAvailable()) {
                continue;
            }
            try {
                $result = $provider->lookup($call);
            } catch (LookupException $e) {
                $failed = true;
                Log::warning('Callsign lookup failed', ['provider' => $provider->key(), 'call' => $call, 'error' => $e->getMessage()]);

                continue;
            }
            if ($result) {
                return Callsign::updateOrCreate(
                    ['callsign' => $call],
                    $result->toAttributes() + ['looked_up_at' => now()],
                );
            }
        }

        // Nothing found. Keep any older cached data rather than wiping it.
        if ($cached) {
            if (! $failed) {
                $cached->touch();
            }

            return $cached;
        }

        $record = new Callsign(['callsign' => $call, 'found' => false]);
        if (! $failed) {
            // Remember "not found" for a while so we don't hammer the services.
            $record->looked_up_at = now();
            $record->save();
        }

        return $record;
    }

    private function needsRefresh(Callsign $cached): bool
    {
        if (! $cached->found) {
            return ! $cached->looked_up_at
                || $cached->looked_up_at->lt(now()->subDays(self::NOT_FOUND_RETRY_DAYS));
        }

        return $cached->isStale();
    }
}
