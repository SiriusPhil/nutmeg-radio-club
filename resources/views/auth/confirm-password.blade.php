<x-layouts.guest title="Confirm password">
    <div class="mb-6 grid size-12 place-items-center rounded-xl bg-signal-100 text-signal-600"><x-icon name="lock" class="size-6" /></div>
    <h2 class="text-2xl font-bold tracking-tight text-ink-900">Confirm your password</h2>
    <p class="mt-1 text-sm text-ink-500">This is a sensitive area. Please enter your password to continue.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button class="btn-primary w-full py-2.5">Continue</button>
    </form>
</x-layouts.guest>
