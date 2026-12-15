<?php

namespace App\Support\Events;

use App\Models\Event;
use App\Models\EventSeries;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recurring events. Each occurrence is a full Event row with the same details
 * as the first, at its own date (same time of day and length).
 *
 * Editing "this and following" (or changing the repeat) splits the series at
 * the occurrence being edited: earlier ones keep the old rule; that occurrence
 * and the ones after it are made again from the form.
 */
class Series
{
    public static function create(Event $first, array $rule): EventSeries
    {
        return DB::transaction(function () use ($first, $rule) {
            $series = EventSeries::create([
                'freq' => $rule['freq'], 'interval' => $rule['interval'] ?? 1, 'weekdays' => $rule['weekdays'] ?: null,
                'monthly_mode' => $rule['monthly_mode'] ?? null, 'until' => $rule['until'] ?? null, 'count' => $rule['count'] ?? null,
            ]);
            $first->forceFill(['series_id' => $series->id])->saveQuietly();

            foreach (array_slice(Recurrence::starts($first->starts_at, $rule), 1) as $start) {
                self::copyTo($first, $start, $series->id);
            }

            return $series;
        });
    }

    public static function copyTo(Event $source, Carbon $start, ?int $seriesId): Event
    {
        $length = $source->ends_at && $source->ends_at->gt($source->starts_at)
            ? $source->starts_at->diffInSeconds($source->ends_at) : null;

        $copy = $source->replicate(['slug', 'series_id']);
        $copy->series_id = $seriesId;
        $copy->starts_at = $start;
        $copy->ends_at = $length !== null ? $start->copy()->addSeconds((int) $length) : null;
        $copy->slug = Event::uniqueSlug($source->title, $start);
        $copy->saveQuietly();

        return $copy;
    }

    /** The occurrences after $event in its series. */
    public static function following(Event $event)
    {
        return Event::where('series_id', $event->series_id)
            ->where(fn ($q) => $q->where('starts_at', '>', $event->getRawOriginal('starts_at'))
                ->orWhere(fn ($w) => $w->where('starts_at', $event->getRawOriginal('starts_at'))->where('id', '>', $event->id)));
    }

    /** Copy the plain details (not dates) of $event to the later occurrences. */
    public static function applyDetailsToFollowing(Event $event, Carbon $oldStart): void
    {
        $shift = $oldStart->diffInSeconds($event->starts_at, false);
        $length = $event->ends_at ? $event->starts_at->diffInSeconds($event->ends_at) : null;
        $fields = collect($event->getFillable())->diff(['slug', 'series_id', 'starts_at', 'ends_at', 'author_id'])->all();

        foreach (Event::where('series_id', $event->series_id)->where('starts_at', '>', $oldStart)->whereKeyNot($event->id)->get() as $e) {
            $e->fill($event->only($fields));
            $e->starts_at = $e->starts_at->copy()->addSeconds((int) $shift);
            $e->ends_at = $length !== null ? $e->starts_at->copy()->addSeconds((int) $length) : null;
            $e->saveQuietly();
        }
    }

    /**
     * After "this and following" was saved with a changed repeat: end the old
     * series before $event, remove the later occurrences, and make them again
     * from $event with $rule (null = stop repeating from here).
     */
    public static function rebuildFrom(Event $event, ?array $rule): int
    {
        return DB::transaction(function () use ($event, $rule) {
            $oldSeries = $event->series;
            if ($oldSeries) {
                self::following($event)->get()->each->delete();
                $earlier = Event::where('series_id', $oldSeries->id)->whereKeyNot($event->id)->count();
                if ($earlier === 0) {
                    $oldSeries->delete();
                } else {
                    $oldSeries->update(['until' => $event->starts_at->copy()->subDay()->toDateString(), 'count' => null]);
                }
                $event->forceFill(['series_id' => null])->saveQuietly();
            }

            if (! $rule) {
                return 1;
            }

            return self::create($event->fresh(), $rule)->events()->count();
        });
    }
}
