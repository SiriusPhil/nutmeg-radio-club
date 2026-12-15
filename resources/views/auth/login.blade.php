<x-layouts.guest title="Sign in">
    <h2 class="text-2xl font-bold tracking-tight text-ink-900">Welcome back</h2>
    <p class="mt-1 text-sm text-ink-500">Sign in to the {{ config('gbarc.club_short') }} control panel.</p>

    @if (session('status'))
        <div class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-ink-600">
                <input type="checkbox" name="remember" class="size-4 rounded border-ink-300 text-signal-500 focus:ring-signal-500">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-signal-600 hover:text-signal-700">Forgot password?</a>
        </div>

        <button class="btn-primary w-full py-2.5">Sign in</button>
    </form>
</x-layouts.guest>
