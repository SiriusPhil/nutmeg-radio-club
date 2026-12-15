<?php

namespace Tests\Unit;

use App\Services\Callsign\NameFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NameFormatterTest extends TestCase
{
    public static function names(): array
    {
        return [
            'suffix after comma' => ['MICHAEL D ORAWSKY, JR', 'Michael', 'Orawsky Jr'],
            'callook stray period' => ['MICHAEL D ORAWSKY, JR .', 'Michael', 'Orawsky Jr'],
            'suffix first' => ['JR MICHAEL D ORAWSKY', 'Michael', 'Orawsky Jr'],
            'last, first' => ['DOE, JOHN A', 'John', 'Doe'],
            'last, first, suffix' => ['SMITH, ROBERT, III', 'Robert', 'Smith III'],
            'plain' => ['JANE Q DOE', 'Jane', 'Doe'],
            'trailing suffix' => ['JOHN Q PUBLIC SR.', 'John', 'Public Sr'],
            'leading initial' => ['J MICHAEL FOX', 'Michael', 'Fox'],
            'irish' => ["SEAN O'BRIEN", 'Sean', "O'Brien"],
            'club' => ['GBARC', 'Gbarc', null],
        ];
    }

    #[DataProvider('names')]
    public function test_split_full(string $raw, ?string $first, ?string $last): void
    {
        $this->assertSame([$first, $last], NameFormatter::splitFull($raw));
    }

    public function test_spoken_first(): void
    {
        $this->assertSame('Michael', NameFormatter::spokenFirst('Jr Michael D'));
        $this->assertSame('Michael', NameFormatter::spokenFirst('MICHAEL D'));
        $this->assertSame('Bob', NameFormatter::spokenFirst('Bob'));
        $this->assertNull(NameFormatter::spokenFirst(''));
    }
}
