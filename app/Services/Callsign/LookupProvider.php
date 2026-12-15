<?php

namespace App\Services\Callsign;

interface LookupProvider
{
    /** Short key, e.g. "qrz". */
    public function key(): string;

    /** False when the provider is not configured (e.g. no credentials). */
    public function isAvailable(): bool;

    /**
     * Return the result, or null when the call is not found.
     *
     * @throws LookupException when the service fails (network, auth, ...)
     */
    public function lookup(string $callsign): ?LookupResult;
}
