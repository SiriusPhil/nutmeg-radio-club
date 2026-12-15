<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Callsign\CallookProvider;
use App\Services\Callsign\CallsignLookup;
use App\Services\Callsign\QrzXmlProvider;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CallsignLookup::class, function ($app) {
            $available = [
                'qrz' => QrzXmlProvider::class,
                'callook' => CallookProvider::class,
            ];
            $providers = collect(config('gbarc.lookup.providers'))
                ->map(fn ($key) => trim($key))
                ->filter(fn ($key) => isset($available[$key]))
                ->map(fn ($key) => $app->make($available[$key]))
                ->values()->all();

            return new CallsignLookup($providers);
        });
    }

    public function boot(): void
    {
        // Strong passwords everywhere; in production also refuse known-breached ones.
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Abilities
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('run-nets', fn (User $user) => $user->canRunNets());
        Gate::define('view-nets', fn (User $user) => $user->is_active);
        Gate::define('view-members', fn (User $user) => $user->is_active);
        Gate::define('manage-members', fn (User $user) => $user->canRunNets());
        Gate::define('view-audit-log', fn (User $user) => $user->isAdmin());

        // Security audit trail
        Event::listen(Login::class, function (Login $event) {
            $event->user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ])->saveQuietly();
            AuditLog::record('login', 'Signed in', $event->user->getAuthIdentifier());
        });
        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                AuditLog::record('logout', 'Signed out', $event->user->getAuthIdentifier());
            }
        });
        Event::listen(Failed::class, function (Failed $event) {
            $email = $event->credentials['email'] ?? '?';
            AuditLog::record('login_failed', 'Failed sign-in for '.$email, $event->user?->getAuthIdentifier());
        });
        Event::listen(Lockout::class, function (Lockout $event) {
            AuditLog::record('lockout', 'Too many sign-in attempts for '.$event->request->input('email'));
        });
    }
}
