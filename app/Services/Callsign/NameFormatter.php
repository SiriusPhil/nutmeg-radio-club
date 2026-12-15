<?php

namespace App\Services\Callsign;

final class NameFormatter
{
    private const SUFFIX = '/^(JR|SR|II|III|IV|V|VI|ESQ|MD|PHD|DDS)\.?$/i';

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
        $value = preg_replace_callback("/(Mc|O')(\\p{Ll})/u", fn ($m) => $m[1].mb_strtoupper($m[2]), $value);

        // Roman numerals stay upper case: "Iii" -> "III"
        return preg_replace_callback('/\b(Ii|Iii|Iv|Vi)\b/', fn ($m) => strtoupper($m[1]), $value);
    }

    public static function isPunctuation(string $token): bool
    {
        return (bool) preg_match('/^[\p{P}\p{S}]+$/u', $token);
    }

    public static function isSuffix(string $token): bool
    {
        return (bool) preg_match(self::SUFFIX, trim($token, " ,"));
    }

    /**
     * The name to say on the air from a given-names string:
     * "Michael D" -> "Michael", "J Michael" -> "Michael", "Jr Michael" -> "Michael".
     */
    public static function spokenFirst(?string $given): ?string
    {
        $tokens = array_values(array_filter(
            preg_split('/[\s,]+/', trim((string) $given)) ?: [],
            fn ($t) => $t !== '' && ! self::isPunctuation($t) && ! self::isSuffix($t),
        ));
        if ($tokens === []) {
            return null;
        }
        foreach ($tokens as $t) {
            if (mb_strlen(rtrim($t, '.')) > 1) {
                return self::title(rtrim($t, '.'));
            }
        }

        return self::title(rtrim($tokens[0], '.'));
    }

    /**
     * Split a full name into [first, last], handling the formats the license
     * databases use: "MICHAEL D ORAWSKY, JR", "ORAWSKY, MICHAEL D",
     * "JR MICHAEL D ORAWSKY", "JOHN Q PUBLIC III".
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function splitFull(?string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            return [null, null];
        }

        // Pull suffixes out, wherever they appear.
        $suffixes = [];
        $segments = [];
        foreach (array_map('trim', explode(',', $name)) as $segment) {
            $kept = [];
            foreach (explode(' ', $segment) as $token) {
                if ($token === '' || self::isPunctuation($token)) {
                    continue;
                }
                self::isSuffix($token) ? $suffixes[] = rtrim($token, '.') : $kept[] = $token;
            }
            if ($kept !== []) {
                $segments[] = implode(' ', $kept);
            }
        }
        if ($segments === []) {
            return [null, null];
        }

        if (count($segments) >= 2) {
            // "LAST, FIRST M"
            $last = $segments[0];
            $given = $segments[1];
        } else {
            $tokens = explode(' ', $segments[0]);
            if (count($tokens) === 1) {
                return [self::title($tokens[0]), null];
            }
            $last = array_pop($tokens);
            $given = implode(' ', $tokens);
        }

        $last = self::title($last);
        if ($suffixes !== []) {
            $last .= ' '.self::title(implode(' ', $suffixes));
        }

        return [self::spokenFirst($given), $last];
    }
}
