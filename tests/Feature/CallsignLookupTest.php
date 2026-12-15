<?php

namespace Tests\Feature;

use App\Models\Callsign;
use App\Services\Callsign\CallsignLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CallsignLookupTest extends TestCase
{
    use RefreshDatabase;

    private function qrzXml(string $inner): string
    {
        return '<?xml version="1.0" encoding="utf-8" ?><QRZDatabase version="1.34" xmlns="http://xmldata.qrz.com">'.$inner.'</QRZDatabase>';
    }

    public function test_base_call_parsing(): void
    {
        $this->assertSame('W1ABC', CallsignLookup::baseCall('w1abc/m'));
        $this->assertSame('W1ABC', CallsignLookup::baseCall('VE3/W1ABC/P'));
        $this->assertSame('KC1XYZ', CallsignLookup::baseCall(' kc1-xyz '));
        $this->assertTrue(CallsignLookup::isValid('N1A'));
        $this->assertFalse(CallsignLookup::isValid('HELLO'));
        $this->assertFalse(CallsignLookup::isValid('12345'));
    }

    public function test_qrz_lookup_is_used_and_cached(): void
    {
        config(['services.qrz.username' => 'w1abc', 'services.qrz.password' => 'secret']);

        Http::fake([
            'xmldata.qrz.com/*' => function ($request) {
                if (str_contains($request->url(), 'username=')) {
                    return Http::response($this->qrzXml('<Session><Key>abc123</Key></Session>'));
                }

                return Http::response($this->qrzXml(
                    '<Callsign><call>W1AW</call><fname>HIRAM P</fname><name>MAXIM</name><nickname>Hi</nickname>'.
                    '<addr2>NEWINGTON</addr2><state>CT</state><country>United States</country><grid>FN31pr</grid><class>E</class></Callsign>'.
                    '<Session><Key>abc123</Key></Session>'
                ));
            },
            'callook.info/*' => Http::response(['status' => 'INVALID']),
        ]);

        $record = app(CallsignLookup::class)->find('w1aw');

        $this->assertSame('qrz', $record->source);
        $this->assertSame('Hiram', $record->first_name);
        $this->assertSame('Maxim', $record->last_name);
        $this->assertSame('Hi', $record->spokenName());
        $this->assertSame('Newington, CT', $record->location());

        // Second lookup comes from the local cache: no new HTTP calls.
        Http::fake(fn () => throw new \RuntimeException('should not be called'));
        $this->assertSame('Hiram Maxim', app(CallsignLookup::class)->find('W1AW')->fullName());
    }

    public function test_falls_back_to_callook_when_qrz_fails(): void
    {
        config(['services.qrz.username' => 'w1abc', 'services.qrz.password' => 'wrong']);

        Http::fake([
            'xmldata.qrz.com/*' => Http::response($this->qrzXml('<Session><Error>Username/password incorrect</Error></Session>')),
            'callook.info/*' => Http::response([
                'status' => 'VALID',
                'current' => ['callsign' => 'KC1ABC', 'operClass' => 'GENERAL'],
                'name' => 'JANE Q DOE',
                'address' => ['line1' => '1 MAIN ST', 'line2' => 'BRIDGEPORT, CT 06604'],
                'location' => ['gridsquare' => 'FN31lc'],
            ]),
        ]);

        $record = app(CallsignLookup::class)->find('kc1abc');

        $this->assertSame('callook', $record->source);
        $this->assertSame('Jane', $record->spokenName());
        $this->assertSame('Jane Doe', $record->fullName());
        $this->assertSame('Bridgeport, CT', $record->location());
    }

    public function test_suffix_is_not_used_as_first_name(): void
    {
        config(['services.qrz.username' => null]);
        Http::fake(['callook.info/*' => Http::response([
            'status' => 'VALID', 'name' => 'MICHAEL D ORAWSKY, JR',
            'address' => ['line2' => 'NEWTOWN, CT 06470'], 'current' => ['operClass' => 'EXTRA'],
        ])]);

        $record = app(CallsignLookup::class)->find('N1OK');

        $this->assertSame('Michael', $record->spokenName());
        $this->assertSame('Michael Orawsky Jr', $record->fullName());
    }

    public function test_qrz_fname_with_suffix_and_initial(): void
    {
        config(['services.qrz.username' => 'u', 'services.qrz.password' => 'p']);
        Http::fake(['xmldata.qrz.com/*' => function ($request) {
            if (str_contains($request->url(), 'username=')) {
                return Http::response($this->qrzXml('<Session><Key>k</Key></Session>'));
            }

            return Http::response($this->qrzXml('<Callsign><call>N1OK</call><fname>Jr Michael D</fname><name>Orawsky</name></Callsign><Session><Key>k</Key></Session>'));
        }]);

        $record = app(CallsignLookup::class)->find('N1OK');

        $this->assertSame('Michael', $record->spokenName());
        $this->assertSame('Michael Orawsky Jr', $record->fullName());
    }

    public function test_skips_qrz_without_credentials(): void
    {
        config(['services.qrz.username' => null, 'services.qrz.password' => null]);
        Http::fake([
            'callook.info/*' => Http::response(['status' => 'VALID', 'name' => 'DOE, JOHN', 'address' => ['line2' => 'TRUMBULL, CT 06611']]),
        ]);

        $record = app(CallsignLookup::class)->find('N1XYZ');

        $this->assertSame('John', $record->first_name);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'qrz.com'));
    }

    public function test_not_found_is_remembered(): void
    {
        config(['services.qrz.username' => null]);
        Http::fake(['callook.info/*' => Http::response(['status' => 'INVALID'])]);

        $record = app(CallsignLookup::class)->find('VE3ZZZ');
        $this->assertFalse($record->found);

        app(CallsignLookup::class)->find('VE3ZZZ');
        Http::assertSentCount(1);
    }

    public function test_preferred_name_survives_refresh(): void
    {
        Callsign::create(['callsign' => 'N1ABC', 'first_name' => 'Robert', 'preferred_name' => 'Bob', 'looked_up_at' => now()->subYear()]);
        config(['services.qrz.username' => null]);
        Http::fake(['callook.info/*' => Http::response(['status' => 'VALID', 'name' => 'ROBERT SMITH'])]);

        $this->assertSame('Bob', app(CallsignLookup::class)->find('N1ABC')->spokenName());
    }
}
