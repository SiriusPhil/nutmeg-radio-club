<?php

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use App\Support\Events\Ics;
use Illuminate\Http\Request;

/**
 * A personal calendar feed for Apple Calendar, Google Calendar or Outlook.
 * The secret in the address stands in for signing in; it can be reset.
 */
class CalendarFeedController extends Controller
{
    public function show(string $token)
    {
        $user = User::where('calendar_token', $token)->where('is_active', true)->first();
        abort_unless($user && strlen($token) >= 40, 404);

        $events = Event::published()->visibleTo($user)
            ->where('starts_at', '>=', now()->subMonths(3))->where('starts_at', '<=', now()->addYear())
            ->with('club')->orderBy('starts_at')->get();

        return response(Ics::calendar($events, config('platform.name')), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }

    public function subscribe(Request $request)
    {
        $url = route('calendar.feed', $request->user()->calendarToken());

        return view('events.subscribe', ['url' => $url, 'webcal' => preg_replace('#^https?://#', 'webcal://', $url)]);
    }

    public function reset(Request $request)
    {
        $request->user()->forceFill(['calendar_token' => null])->save();
        $request->user()->calendarToken();

        return redirect()->route('calendar.subscribe')->with('status', 'Made a new address. The old one no longer works; subscribe again with this one.');
    }
}
