<?php

namespace App\Http\Middleware;

use App\Models\Club;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * For routes under /clubs/{club}: checks the person belongs to the club and
 * makes it the "current club" for links, views and the audit log.
 */
class SetCurrentClub
{
    public function handle(Request $request, Closure $next): Response
    {
        $club = $request->route('club');
        if (! $club instanceof Club) {
            $club = Club::where('slug', $club)->firstOrFail();
        }

        abort_unless(Gate::allows('view-club', $club), 403, 'You are not a member of this club on the platform.');

        app()->instance('currentClub', $club);
        URL::defaults(['club' => $club->slug]);
        View::share('currentClub', $club);
        $request->session()->put('current_club', $club->slug);

        return $next($request);
    }
}
