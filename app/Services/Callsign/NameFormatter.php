<?php

namespace App\Services\Callsign;

final class NameFormatter
{
    /** "JOHN Q" -> "John Q", "o'brien" -> "O'Brien", leaves mixed case alone. */
    public static function title(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if ($value !== mb_strtoupper($value) && $value !== mb_strtolower($value)) {
            return $value; // already mixed case, trust it
        }

        $value = mb_convert_case(mb_strtolower($value), MB_CASE_TITLE);

        return preg_replace_callback("/(Mc|O')(\\p{Ll})/u", fn ($m) => $m[1].mb_strtoupper($m[2]), $value);
    }

    /** First word only: "John Q" -> "John". */
    public static function firstWord(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : explode(' ', $value)[0];
    }
}
