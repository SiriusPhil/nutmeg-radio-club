<x-layouts.guest title="Two-factor check">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <div class="mb-6 grid size-12 place-items-center rounded-xl bg-signal-100 text-signal-600"><x-icon name="shield" class="size-6" /></div>
        <h2 class="text-2xl font-bold tracking-tight text-ink-900">Two-factor check</h2>
        <p class="mt-1 text-sm text-ink-500" x-show="!recovery">Enter the 6-digit code from your authenticator app.</p>
        <p class="mt-1 text-sm text-ink-500" x-show="recovery" x-cloak>Enter one of your emergency recovery codes.</p>

        <form method="POST" action="{{ url('/two-factor-challenge') }}" class="mt-8 space-y-5">
            @csrf
            <div x-show="!recovery">
                <x-field name="code" label="Code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" x-bind:disabled="recovery" autofocus input-class="font-mono tracking-[0.5em] text-center text-lg" />
            </div>
            <div x-show="recovery" x-cloak>
                <x-field name="recovery_code" label="Recovery code" autocomplete="off" x-bind:disabled="!recovery" />
            </div>
            <button class="btn-primary w-full py-2.5">Verify</button>
        </form>

        <button type="button" class="mt-6 text-sm font-medium text-signal-600 hover:text-signal-700" @click="recovery = !recovery">
            <span x-show="!recovery">Lost your phone? Use a recovery code</span>
            <span x-show="recovery" x-cloak>Use an authenticator code instead</span>
        </button>
    </div>
</x-layouts.guest>
