<?php

namespace App\Services\Callsign;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;

/**
 * QRZ.com XML Logbook Data lookups. Requires a QRZ XML subscription.
 * Docs: https://www.qrz.com/XML/current_spec.html
 */
class QrzXmlProvider implements LookupProvider
{
    private const SESSION_CACHE_KEY = 'qrz.session_key';

    public function key(): string
    {
        return 'qrz';
    }

    public function isAvailable(): bool
    {
        return filled(config('services.qrz.username')) && filled(config('services.qrz.password'));
    }

    public function lookup(string $callsign): ?LookupResult
    {
        $xml = $this->query(['s' => $this->sessionKey(), 'callsign' => $callsign]);
        $error = (string) ($xml->Session->Error ?? '');

        // Expired / invalid session: log in again once and retry.
        if ($error !== '' && preg_match('/session|invalid/i', $error) && ! str_starts_with($error, 'Not found')) {
            Cache::forget(self::SESSION_CACHE_KEY);
            $xml = $this->query(['s' => $this->sessionKey(), 'callsign' => $callsign]);
            $error = (string) ($xml->Session->Error ?? '');
        }

        if (str_starts_with($error, 'Not found')) {
            return null;
        }
        if ($error !== '' && ! isset($xml->Callsign)) {
            throw new LookupException('QRZ: '.$error);
        }
        if (! isset($xml->Callsign)) {
            return null;
        }

        $c = $xml->Callsign;
        // QRZ's fname can hold middle initials or a suffix ("Jr Michael D").
        $last = NameFormatter::title(trim((string) $c->name));
        $suffixes = array_filter(preg_split('/[\s,]+/', (string) $c->fname) ?: [], fn ($t) => NameFormatter::isSuffix($t));
        if ($last && $suffixes && ! preg_match('/\b(Jr|Sr|I{2,3}|IV)\b/i', $last)) {
            $last .= ' '.NameFormatter::title(implode(' ', array_map(fn ($t) => rtrim($t, '.,'), $suffixes)));
        }

        return new LookupResult(
            callsign: strtoupper((string) $c->call ?: $callsign),
            firstName: NameFormatter::spokenFirst((string) $c->fname),
            lastName: $last,
            nickname: NameFormatter::title((string) $c->nickname),
            city: NameFormatter::title((string) $c->addr2),
            state: ((string) $c->state) ?: null,
            country: ((string) $c->country) ?: null,
            grid: ((string) $c->grid) ?: null,
            licenseClass: ((string) $c->class) ?: null,
            source: 'qrz',
        );
    }

    private function sessionKey(): string
    {
        return Cache::remember(self::SESSION_CACHE_KEY, now()->addMinutes(55), function () {
            $xml = $this->query([
                'username' => config('services.qrz.username'),
                'password' => config('services.qrz.password'),
            ]);
            $key = (string) ($xml->Session->Key ?? '');
            if ($key === '') {
                throw new LookupException('QRZ login failed: '.((string) ($xml->Session->Error ?? 'no session key')));
            }

            return $key;
        });
    }

    private function query(array $params): SimpleXMLElement
    {
        try {
            $response = Http::timeout(config('platform.lookup.timeout', 5))
                ->accept('text/xml')
                ->get(config('services.qrz.url'), $params + ['agent' => config('services.qrz.agent')]);
        } catch (ConnectionException $e) {
            throw new LookupException('QRZ unreachable: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new LookupException('QRZ HTTP '.$response->status());
        }

        // Drop the default namespace so SimpleXML property access works.
        $body = preg_replace('/\sxmlns="[^"]*"/', '', $response->body(), 1);
        $xml = @simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new LookupException('QRZ returned invalid XML');
        }

        return $xml;
    }
}
