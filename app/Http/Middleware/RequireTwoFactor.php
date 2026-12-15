<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends users whose role requires 2FA to the security page until it is on. */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustSetUpTwoFactor() && ! $request->routeIs('profile.*', 'logout')) {
            if ($request->expectsJson()) {
                abort(403, 'Two-factor authentication must be turned on first.');
            }

            return redirect()->route('profile.security')
                ->with('warning', 'Please turn on two-factor authentication to continue. It protects the club\'s data if your password is ever stolen.');
        }

        return $next($request);
    }
}
