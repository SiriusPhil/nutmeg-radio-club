<x-layouts.guest title="Reset password">
    <h2 class="text-2xl font-bold tracking-tight text-ink-900">Reset your password</h2>
    <p class="mt-1 text-sm text-ink-500">Enter your email and we'll send a reset link.</p>

    @if (session('status'))
        <div class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus />
        <button class="btn-primary w-full py-2.5">Email reset link</button>
    </form>
    <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-medium text-signal-600 hover:text-signal-700">Back to sign in</a>
</x-layouts.guest>
