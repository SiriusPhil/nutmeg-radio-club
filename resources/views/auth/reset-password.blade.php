<x-layouts.guest title="Choose a new password">
    <h2 class="text-2xl font-bold tracking-tight text-ink-900">Choose a new password</h2>
    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email" type="email" :value="$request->email" required />
        <x-field name="password" label="New password" type="password" autocomplete="new-password" required hint="At least 12 characters with upper & lower case and a number." />
        <x-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button class="btn-primary w-full py-2.5">Save password</button>
    </form>
</x-layouts.guest>
