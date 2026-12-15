<x-layouts.app :title="$net->exists ? 'Edit net' : 'Start a net'">
    <div class="mx-auto max-w-3xl">
        <a href="{{ $net->exists ? route('nets.show', $net) : route('nets.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Back</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $net->exists ? 'Edit net details' : 'Start a net' }}</h1>
        @if ($previous)
            <p class="mt-1 text-sm text-ink-500">Filled in from your last net on {{ $previous->net_date->format('M j') }}. Change anything that's different tonight.</p>
        @endif

        <form method="POST" action="{{ $net->exists ? route('nets.update', $net) : route('nets.store') }}" class="card mt-6 space-y-8 p-6 sm:p-8">
            @csrf
            @if ($net->exists) @method('PUT') @endif

            <div class="grid gap-5 sm:grid-cols-6">
                <x-field name="name" label="Net name" :value="$net->name" required class="sm:col-span-6" placeholder="{{ $currentClub->short_name }} Weekly Net" />
                <x-field name="net_date" label="Date" type="date" :value="optional($net->net_date)->format('Y-m-d')" required class="sm:col-span-3" />
                <x-field name="start_time" label="Start time" type="time" :value="$net->start_time ? substr($net->start_time, 0, 5) : null" class="sm:col-span-3" />
                <x-field name="sponsor" label="Sponsor" :value="$net->sponsor" required class="sm:col-span-6" hint="Who is sponsoring the net, e.g. {{ $currentClub->short_name }}, ARES, or a partner club." />
            </div>

            <div class="border-t border-ink-100 pt-8">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-400">On the air</h2>
                <div class="grid gap-5 sm:grid-cols-6">
                    <x-field name="frequency" label="Frequency (MHz)" type="number" step="0.0001" min="0" :value="$net->frequency ? rtrim(rtrim((string) $net->frequency, '0'), '.') : null" required class="sm:col-span-3" placeholder="146.520" input-class="font-mono" />
                    <x-field name="mode" label="Mode" class="sm:col-span-3">
                        <select id="mode" name="mode" class="input" required>
                            @foreach (\App\Models\Net::MODES as $mode)
                                <option value="{{ $mode }}" @selected(old('mode', $net->mode) === $mode)>{{ $mode }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="repeater" label="Repeater / tone / offset" :value="$net->repeater" class="sm:col-span-6" placeholder="e.g. W1XYZ repeater, −0.600, PL 77.0" />
                </div>
            </div>

            <div class="border-t border-ink-100 pt-8">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-400">Net control</h2>
                <div class="grid gap-5 sm:grid-cols-6">
                    <x-field name="net_control_callsign" label="Net control callsign" :value="$net->net_control_callsign" class="sm:col-span-2" input-class="font-mono uppercase" />
                    <x-field name="net_control_name" label="Net control name" :value="$net->net_control_name" class="sm:col-span-4" hint="Leave blank and we'll look it up from the callsign." />
                    <x-field name="notes" label="Notes" class="sm:col-span-6">
                        <textarea id="notes" name="notes" rows="3" class="input" placeholder="Traffic, announcements, conditions…">{{ old('notes', $net->notes) }}</textarea>
                    </x-field>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-6">
                <a href="{{ $net->exists ? route('nets.show', $net) : route('nets.index') }}" class="btn-ghost">Cancel</a>
                <button class="btn-primary">{{ $net->exists ? 'Save changes' : 'Create net & start logging' }}</button>
            </div>
        </form>

        @if ($net->exists)
            <form method="POST" action="{{ route('nets.destroy', $net) }}" class="mt-6 text-right" onsubmit="return confirm('Delete this net and all of its check-ins? This cannot be undone.')">
                @csrf @method('DELETE')
                <button class="text-sm font-medium text-red-600 hover:text-red-700">Delete this net</button>
            </form>
        @endif
    </div>
</x-layouts.app>
