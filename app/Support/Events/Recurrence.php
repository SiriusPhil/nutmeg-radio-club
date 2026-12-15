<?php

namespace App\Support\Events;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Repeat rules for calendar events, and the dates they give.
 *
 * A rule: ['freq' => daily|weekly|monthly|yearly, 'interval' => 1.., 'weekdays' => [0..6] (weekly,
 * 0 = Sunday), 'monthly_mode' => day|nth (monthly: "on the 14th" or "on the 2nd Tuesday"),
 * 'until' => 'Y-m-d' or null, 'count' => int or null]. Each occurrence keeps the first one's time
 * of day and length. A month without the day (the 31st, Feb 29) is skipped, as other calendars do.
 */
class Recurrence
{
    public const FREQS = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];

    public const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    /** At most this many occurrences, and none more than this many years after the first. */
    public const MAX_OCCURRENCES = 200;

    public const MAX_YEARS = 2;

    /**
     * The start of every occurrence, the first one included.
     *
     * @return Carbon[]
     */
    public static function starts(CarbonInterface $first, array $rule): array
    {
        $first = Carbon::instance($first)->copy();
        $interval = max(1, (int) ($rule['interval'] ?? 1));
        $limit = min(self::MAX_OCCURRENCES, (int) ($rule['count'] ?? 0) ?: self::MAX_OCCURRENCES);
        $hardEnd = $first->copy()->addYears(self::MAX_YEARS)->endOfDay();
        $until = ! empty($rule['until']) ? Carbon::parse($rule['until'])->endOfDay() : $hardEnd;
        $until = $until->min($hardEnd);
        $time = [$first->hour, $first->minute, $first->second];

        $out = [];
        $add = function (Carbon $day) use (&$out, $first, $until, $limit, $time) {
            $at = $day->copy()->setTime(...$time);
            if ($at->lt($first) || $at->gt($until) || count($out) >= $limit) {
                return;
            }
            $out[$at->format('Y-m-d H:i:s')] = $at;
        };

        switch ($rule['freq'] ?? null) {
            case 'daily':
                for ($d = $first->copy()->startOfDay(); $d->lte($until) && count($out) < $limit; $d->addDays($interval)) {
                    $add($d);
                }
                break;

            case 'weekly':
                $days = array_values(array_unique(array_map('intval', $rule['weekdays'] ?? []))) ?: [$first->dayOfWeek];
                sort($days);
                for ($week = $first->copy()->startOfWeek(Carbon::SUNDAY); $week->lte($until) && count($out) < $limit; $week->addWeeks($interval)) {
                    foreach ($days as $dow) {
                        $add($week->copy()->addDays($dow));
                    }
                }
                break;

            case 'monthly':
                $nth = ($rule['monthly_mode'] ?? 'day') === 'nth';
                [$n, $dow] = self::nthOf($first);
                for ($m = $first->copy()->startOfMonth(); $m->lte($until) && count($out) < $limit; $m->addMonthsNoOverflow($interval)) {
                    $day = $nth ? self::nthWeekday($m, $n, $dow) : ($first->day <= $m->daysInMonth ? $m->copy()->day($first->day) : null);
                    if ($day) {
                        $add($day);
                    }
                }
                break;

            case 'yearly':
                for ($y = $first->year; $y <= $until->year && count($out) < $limit; $y += $interval) {
                    if ($first->month === 2 && $first->day === 29 && ! Carbon::create($y)->isLeapYear()) {
                        continue;
                    }
                    $add(Carbon::create($y, $first->month, $first->day));
                }
                break;

            default:
                return [$first];
        }

        ksort($out);

        return array_values($out) ?: [$first];
    }

    /** [n, weekday] of a date: the 2nd Tuesday is [2, 2]; the last week of the month is n = -1. */
    public static function nthOf(CarbonInterface $date): array
    {
        $n = intdiv($date->day - 1, 7) + 1;

        return [$date->day + 7 > $date->daysInMonth && $n >= 5 ? -1 : $n, $date->dayOfWeek];
    }

    private static function nthWeekday(Carbon $month, int $n, int $dow): ?Carbon
    {
        if ($n === -1) {
            $d = $month->copy()->endOfMonth()->startOfDay();
            while ($d->dayOfWeek !== $dow) {
                $d->subDay();
            }

            return $d;
        }
        $d = $month->copy()->startOfMonth();
        while ($d->dayOfWeek !== $dow) {
            $d->addDay();
        }
        $d->addWeeks($n - 1);

        return $d->month === $month->month ? $d : null;
    }

    /** "Every 2 weeks on Tue, Thu · until 06/30/2027", "Every month on the last Friday · 10 times". */
    public static function describe(array $rule, ?CarbonInterface $first = null): string
    {
        $i = max(1, (int) ($rule['interval'] ?? 1));
        $unit = ['daily' => 'day', 'weekly' => 'week', 'monthly' => 'month', 'yearly' => 'year'][$rule['freq'] ?? ''] ?? null;
        if (! $unit) {
            return '';
        }
        $text = $i === 1 ? 'Every ' . $unit : "Every $i {$unit}s";

        if ($rule['freq'] === 'weekly') {
            $days = array_map('intval', $rule['weekdays'] ?? []) ?: ($first ? [$first->dayOfWeek] : []);
            sort($days);
            if ($days) {
                $text .= ' on ' . implode(', ', array_map(fn ($d) => self::WEEKDAYS[$d], $days));
            }
        } elseif ($rule['freq'] === 'monthly' && $first) {
            if (($rule['monthly_mode'] ?? 'day') === 'nth') {
                [$n, $dow] = self::nthOf($first);
                $ord = $n === -1 ? 'last' : [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'][$n];
                $text .= ' on the ' . $ord . ' ' . Carbon::create(2026, 1, 4)->addDays($dow)->format('l');
            } else {
                $text .= ' on day ' . $first->day;
            }
        } elseif ($rule['freq'] === 'yearly' && $first) {
            $text .= ' on ' . $first->format('m/d');
        }

        if (! empty($rule['count'])) {
            $text .= ' · ' . $rule['count'] . ' times';
        } elseif (! empty($rule['until'])) {
            $text .= ' · until ' . Carbon::parse($rule['until'])->format('M j, Y');
        }

        return $text;
    }

    /** The rule from the form's repeat[...] fields, or null for "Does not repeat". */
    public static function fromInput(?array $in): ?array
    {
        $freq = $in['freq'] ?? '';
        if (! isset(self::FREQS[$freq])) {
            return null;
        }
        $ends = $in['ends'] ?? 'until';

        return [
            'freq' => $freq,
            'interval' => max(1, min(99, (int) ($in['interval'] ?? 1))),
            'weekdays' => $freq === 'weekly' ? array_values(array_map('intval', (array) ($in['weekdays'] ?? []))) : [],
            'monthly_mode' => $freq === 'monthly' ? (($in['monthly_mode'] ?? 'day') === 'nth' ? 'nth' : 'day') : null,
            'until' => $ends === 'until' && ! empty($in['until']) ? Carbon::parse($in['until'])->toDateString() : null,
            'count' => $ends === 'count' ? max(1, min(self::MAX_OCCURRENCES, (int) ($in['count'] ?? 1))) : null,
        ];
    }

    /** Validation rules for the repeat[...] fields. */
    public static function rules(): array
    {
        return [
            'repeat' => ['nullable', 'array'],
            'repeat.freq' => ['nullable', 'in:none,' . implode(',', array_keys(self::FREQS))],
            'repeat.interval' => ['nullable', 'integer', 'min:1', 'max:99'],
            'repeat.weekdays' => ['nullable', 'array'],
            'repeat.weekdays.*' => ['integer', 'between:0,6'],
            'repeat.monthly_mode' => ['nullable', 'in:day,nth'],
            'repeat.ends' => ['nullable', 'in:until,count'],
            'repeat.until' => ['nullable', 'date'],
            'repeat.count' => ['nullable', 'integer', 'min:1', 'max:' . self::MAX_OCCURRENCES],
            'scope' => ['nullable', 'in:this,following'],
        ];
    }
}
