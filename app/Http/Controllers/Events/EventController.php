<?php

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Club;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Support\Events\Ics;
use App\Support\Events\Recurrence;
use App\Support\Events\Series;
use App\Support\Html;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    /** The calendar page. */
    public function index(Request $request)
    {
        $user = $request->user();
        $upcoming = Event::published()->visibleTo($user)->upcoming()->with('club')->take(8)->get();

        return view('events.index', [
            'clubs' => $user->accessibleClubs(),
            'categories' => config('events.categories'),
            'upcoming' => $upcoming,
            'canPublish' => $user->can('publish'),
        ]);
    }

    /** Events for the calendar between ?start and ?end (FullCalendar's JSON feed). */
    public function feed(Request $request): JsonResponse
    {
        $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date']]);
        $user = $request->user();
        $from = Carbon::parse(substr((string) $request->query('start'), 0, 19));
        $to = Carbon::parse(substr((string) $request->query('end'), 0, 19));
        abort_if($from->diffInDays($to) > 120, 422, 'Ask for at most four months at a time.');

        $query = Event::visibleTo($user)->between($from, $to)->with('club')->orderBy('starts_at');
        // Drafts show to the people who can edit them.
        if (! $user->isSuperAdmin()) {
            $mine = $user->publishableClubs()->pluck('id');
            $query->where(fn ($q) => $q->where('is_published', true)->orWhereIn('club_id', $mine));
        }

        $scopes = array_filter((array) $request->query('scopes', []));
        if ($scopes) {
            $query->fromScopes(array_map(fn ($s) => $s === 'statewide' ? 'statewide' : (int) $s, $scopes));
        }
        if ($cats = array_filter((array) $request->query('categories', []))) {
            $query->whereIn('category', $cats);
        }

        return response()->json($query->get()->map(fn (Event $e) => [
            'id' => $e->id,
            'title' => ($e->is_cancelled ? 'Cancelled: ' : '').$e->title,
            // Club-local (Connecticut) wall-clock times, shown the same wherever the reader is.
            'start' => $e->all_day ? $e->starts_at->toDateString() : $e->starts_at->format('Y-m-d\\TH:i:s'),
            'end' => $e->all_day ? ($e->ends_at ?? $e->starts_at)->copy()->addDay()->toDateString() : $e->effectiveEnd()->format('Y-m-d\\TH:i:s'),
            'allDay' => $e->all_day,
            'url' => route('events.show', $e),
            'backgroundColor' => $e->color(),
            'borderColor' => $e->color(),
            'classNames' => array_values(array_filter([$e->is_cancelled ? 'is-cancelled' : null, $e->is_published ? null : 'is-draft'])),
            'extendedProps' => [
                'club' => $e->scopeLabel(),
                'category' => $e->categoryLabel(),
                'location' => $e->locationLabel(),
                'when' => $e->whenLabel(),
            ],
        ]));
    }

    public function show(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->canBeSeenBy($user), 404);
        $event->load(['club', 'author', 'series']);

        $mine = $event->rsvps()->where('user_id', $user->id)->first();
        $rsvps = $event->rsvp_enabled ? $event->rsvps()->with('user')->orderByRaw("case response when 'going' then 0 when 'maybe' then 1 else 2 end")->get() : collect();
        $more = $event->series_id ? Series::following($event)->take(5)->get() : collect();

        return view('events.show', compact('event', 'mine', 'rsvps', 'more'));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $preset = $request->query('club') ? Club::firstWhere('slug', $request->query('club')) : null;
        $date = $request->query('date') ? Carbon::parse($request->query('date')) : now()->addDay();
        $event = new Event([
            'category' => 'meeting', 'visibility' => 'members', 'is_published' => true,
            'starts_at' => $date->copy()->setTime(19, 30), 'ends_at' => $date->copy()->setTime(21, 0),
            'club_id' => $preset && $user->canPublishFor($preset) ? $preset->id : ($user->isSuperAdmin() ? null : $user->publishableClubs()->first()?->id),
        ]);

        return view('events.form', $this->formData($request, $event));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $rule = Recurrence::fromInput($request->input('repeat'));

        $event = DB::transaction(function () use ($request, $data, $rule) {
            $event = new Event(['author_id' => $request->user()->id]);
            $this->fill($request, $event, $data);
            $event->slug = Event::uniqueSlug($event->title, $event->starts_at);
            $event->save();
            if ($rule) {
                Series::create($event, $rule);
            }

            return $event;
        });

        $n = $rule ? $event->series->events()->count() : 1;
        AuditLog::record('event_created', "Created event \"{$event->title}\"".($n > 1 ? " ({$n} dates)" : ''));

        return redirect()->route('events.show', $event)->with('status', $n > 1 ? "Saved, with {$n} dates on the calendar." : 'Saved to the calendar.');
    }

    public function edit(Request $request, Event $event)
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);

        return view('events.form', $this->formData($request, $event));
    }

    public function update(Request $request, Event $event)
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);
        $data = $this->validated($request);
        $following = $request->input('scope') === 'following' && $event->series_id;
        $rule = Recurrence::fromInput($request->input('repeat'));
        $oldStart = $event->starts_at->copy();
        $oldRule = $event->series?->toRule();

        $message = DB::transaction(function () use ($request, $event, $data, $following, $rule, $oldStart, $oldRule) {
            $this->fill($request, $event, $data);
            $event->save();

            if ($following) {
                $ruleChanged = ! $rule || array_diff_assoc(array_map('json_encode', $rule), array_map('json_encode', $oldRule)) !== [];
                if ($ruleChanged || ! $event->starts_at->isSameDay($oldStart)) {
                    $n = Series::rebuildFrom($event, $rule);

                    return $rule ? "Saved. This and the following dates were updated ({$n} in all)." : 'Saved. This event no longer repeats.';
                }
                Series::applyDetailsToFollowing($event, $oldStart);

                return 'Saved this and the following dates.';
            }
            if (! $event->series_id && $rule) {
                $n = Series::create($event, $rule)->events()->count();

                return "Saved. It now repeats: {$n} dates on the calendar.";
            }

            return 'Saved.';
        });

        AuditLog::record('event_updated', "Updated event \"{$event->title}\"");

        return redirect()->route('events.show', $event)->with('status', $message);
    }

    public function destroy(Request $request, Event $event)
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);
        $scope = $request->input('scope', 'this');

        $n = DB::transaction(function () use ($event, $scope) {
            if ($event->series_id && $scope === 'all') {
                $all = Event::where('series_id', $event->series_id)->get();
                $all->each->delete();

                return $all->count();
            }
            $n = 1;
            if ($event->series_id && $scope === 'following') {
                $later = Series::following($event)->get();
                $later->each->delete();
                $n += $later->count();
                $event->series?->update(['until' => $event->starts_at->copy()->subDay()->toDateString(), 'count' => null]);
            }
            $event->delete();

            return $n;
        });

        AuditLog::record('event_deleted', "Deleted event \"{$event->title}\"".($n > 1 ? " ({$n} dates)" : ''));

        return redirect()->route('events.index')->with('status', $n > 1 ? "Deleted {$n} dates of \"{$event->title}\"." : "Deleted \"{$event->title}\".");
    }

    /** Add one event to a calendar app. */
    public function ics(Request $request, Event $event)
    {
        abort_unless($event->canBeSeenBy($request->user()), 404);

        return response(Ics::calendar(collect([$event->load('club')]), $event->title), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }

    public function rsvp(Request $request, Event $event)
    {
        $user = $request->user();
        abort_unless($event->canBeSeenBy($user) && $event->rsvp_enabled && ! $event->is_cancelled, 403);
        $data = $request->validate([
            'response' => ['required', Rule::in(array_keys(EventRsvp::RESPONSES))],
            'guests' => ['nullable', 'integer', 'min:0', 'max:10'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $current = $event->rsvps()->where('user_id', $user->id)->first();
        $wasGoing = $current?->response === 'going' ? 1 + $current->guests : 0;
        $guests = $data['response'] === 'going' ? (int) ($data['guests'] ?? 0) : 0;
        if ($data['response'] === 'going' && $event->capacity !== null
            && $event->goingCount() - $wasGoing + 1 + $guests > $event->capacity) {
            return back()->withErrors(['response' => 'Sorry, that would go over the '.$event->capacity.' spots available.']);
        }

        EventRsvp::updateOrCreate(['event_id' => $event->id, 'user_id' => $user->id], [
            'response' => $data['response'], 'guests' => $guests, 'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', 'Thanks, your reply is saved.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'scope_id' => ['required', 'string'],
            'category' => ['required', Rule::in(array_keys(config('events.categories')))],
            'start_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'all_day' => ['nullable', 'boolean'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:200000'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'url:http,https', 'max:255'],
            'on_air' => ['nullable', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:150'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'remove_cover' => ['nullable', 'boolean'],
            'visibility' => ['required', Rule::in(array_keys(Event::VISIBILITIES))],
            'is_published' => ['nullable', 'boolean'],
            'is_cancelled' => ['nullable', 'boolean'],
            'rsvp_enabled' => ['nullable', 'boolean'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ] + Recurrence::rules());

        $data['club'] = $data['scope_id'] === 'statewide' ? null : Club::find((int) $data['scope_id']);
        if ($data['scope_id'] !== 'statewide' && ! $data['club']) {
            abort(422, 'Choose whose event this is.');
        }
        abort_unless($request->user()->canPublishFor($data['club']), 403, 'You can\'t add events there.');

        $allDay = $request->boolean('all_day');
        $start = Carbon::parse($data['start_date'].' '.($allDay ? '00:00' : ($data['start_time'] ?? '00:00')));
        $end = null;
        if ($allDay) {
            $end = ! empty($data['end_date']) && $data['end_date'] !== $data['start_date'] ? Carbon::parse($data['end_date'])->setTime(23, 59) : null;
        } elseif (! empty($data['end_time']) || ! empty($data['end_date'])) {
            $end = Carbon::parse(($data['end_date'] ?? $data['start_date']).' '.($data['end_time'] ?? $data['start_time'] ?? '00:00'));
            if ($end->lte($start)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['end_time' => 'The end must be after the start.']);
            }
        }
        $data['starts_at'] = $start;
        $data['ends_at'] = $end;

        return $data;
    }

    private function fill(Request $request, Event $event, array $data): void
    {
        $event->fill([
            'club_id' => $data['club']?->id,
            'title' => trim($data['title']),
            'category' => $data['category'],
            'summary' => $data['summary'] ?? null,
            'description' => Html::clean($data['description'] ?? ''),
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'all_day' => $request->boolean('all_day'),
            'location_name' => $data['location_name'] ?? null,
            'address' => $data['address'] ?? null,
            'online_url' => $data['online_url'] ?? null,
            'on_air' => $data['on_air'] ?? null,
            'contact' => $data['contact'] ?? null,
            'visibility' => $data['club'] || $data['visibility'] !== 'club' ? $data['visibility'] : 'members',
            'is_published' => $request->boolean('is_published'),
            'is_cancelled' => $request->boolean('is_cancelled'),
            'rsvp_enabled' => $request->boolean('rsvp_enabled'),
            'capacity' => $request->boolean('rsvp_enabled') ? ($data['capacity'] ?? null) : null,
            'updated_by' => $request->user()->id,
        ]);

        if ($request->boolean('remove_cover') && $event->cover_image) {
            Storage::disk('public')->delete($event->cover_image);
            $event->cover_image = null;
        }
        if ($request->hasFile('cover')) {
            $event->cover_image = $request->file('cover')->store('events/'.now()->format('Y/m'), 'public');
        }
    }

    private function formData(Request $request, Event $event): array
    {
        $user = $request->user();
        $scopes = [];
        if ($user->isSuperAdmin()) {
            $scopes['statewide'] = config('platform.name').' (statewide)';
        }
        foreach ($user->publishableClubs() as $club) {
            $scopes[$club->id] = $club->name;
        }
        abort_if($scopes === [], 403);

        return [
            'event' => $event,
            'scopes' => $scopes,
            'categories' => config('events.categories'),
            'rule' => $event->series?->toRule(),
        ];
    }
}
