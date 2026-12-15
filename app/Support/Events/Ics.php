<?php

namespace App\Support\Events;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * iCalendar (RFC 5545) text for the platform calendar: the feed a member subscribes to from
 * Apple Calendar (iPhone, iPad, Mac), Google Calendar or Outlook, and single-event downloads.
 * Times are sent in UTC, so every calendar app shows them in its own time zone correctly.
 */
class Ics
{
    public const CALENDAR_NAME = 'Nutmeg Radio Club';

    public static function calendar(Collection $events, string $name = self::CALENDAR_NAME): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Nutmeg Radio Club//Calendar//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::text($name),
            'X-WR-TIMEZONE:' . config('app.timezone'),
            'X-PUBLISHED-TTL:PT1H',              // ask apps to check hourly
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
        ];
        foreach ($events as $event) {
            array_push($lines, ...self::event($event));
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'fold'], $lines)) . "\r\n";
    }

    /** @return string[] the VEVENT lines */
    public static function event(Event $e): array
    {
        $start = $e->starts_at;
        $end = $e->effectiveEnd();
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'nutmeg';
        $url = route('events.show', $e);

        $lines = ['BEGIN:VEVENT', 'UID:event-'.$e->id.'@'.$host, 'DTSTAMP:'.self::utc($e->updated_at ?? now())];
        if ($e->all_day) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$start->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.($e->ends_at ?? $start)->copy()->startOfDay()->addDay()->format('Ymd'); // exclusive
        } else {
            $lines[] = 'DTSTART:'.self::utc($start);
            $lines[] = 'DTEND:'.self::utc($end);
        }
        $lines[] = 'SUMMARY:'.self::text(($e->is_cancelled ? 'CANCELLED: ' : '').($e->club ? $e->club->short_name.': ' : '').$e->title);
        $details = array_filter([$e->summaryText(400), $e->on_air ? 'On the air: '.$e->on_air : null, $e->online_url, $url]);
        $lines[] = 'DESCRIPTION:'.self::text(implode("\n\n", $details));
        $lines[] = 'URL:'.$url;
        if ($location = $e->locationLabel()) {
            $lines[] = 'LOCATION:'.self::text($location);
        }
        $lines[] = 'STATUS:'.($e->is_cancelled ? 'CANCELLED' : 'CONFIRMED');
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    private static function utc(Carbon|\DateTimeInterface $at): string
    {
        return Carbon::instance($at)->copy()->setTimezone('UTC')->format('Ymd\THis\Z');
    }

    /** Escape text values: backslash, semicolon, comma, newline. */
    private static function text(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", strip_tags($value));

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $value);
    }

    /** Lines over 75 octets continue on the next line after a space. */
    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current . $char) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ") . $current;
                $current = '';
            }
            $current .= $char;
        }

        return $out . "\r\n " . $current;
    }
}
