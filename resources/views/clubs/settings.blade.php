<x-layouts.app title="Club settings">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight">Club settings</h1>
        <p class="mt-1 text-sm text-ink-500">{{ $club->name }}'s profile on {{ config('platform.name') }}, and who can use its tools.</p>
    </div>

    <div class="grid gap-8 lg:grid-cols-5">
        <section class="card p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold">Club profile</h2>
            <form method="POST" action="{{ route('club.settings.update') }}" class="mt-6 space-y-5">
                @csrf @method('PUT')
                <x-field name="name" label="Club name" :value="$club->name" required />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="short_name" label="Short name" :value="$club->short_name" required hint="Used in menus and reports." />
                    <x-field name="callsign" label="Club callsign" :value="$club->callsign" input-class="font-mono uppercase" />
                </div>
                <x-field name="city" label="Town / area" :value="$club->city" />
                <x-field name="website" label="Website" type="url" :value="$club->website" placeholder="https://" />
                <x-field name="description" label="About the club">
                    <textarea id="description" name="description" rows="4" class="input">{{ old('description', $club->description) }}</textarea>
                </x-field>
                <p class="text-xs text-ink-400">Web address: {{ url('/clubs/'.$club->slug) }}</p>
                <button class="btn-dark">Save profile</button>
            </form>
        </section>

        <section class="lg:col-span-3 space-y-6">
            <div class="card overflow-hidden">
                <div class="border-b border-ink-100 px-6 py-4">
                    <h2 class="text-lg font-semibold">Team</h2>
                    <p class="text-sm text-ink-500">People who can sign in and use {{ $club->short_name }}'s tools.</p>
                    @error('team') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <ul class="divide-y divide-ink-100">
                    @forelse ($team as $person)
                        <li class="flex flex-wrap items-center gap-4 px-6 py-3">
                            <div class="grid size-9 place-items-center rounded-full bg-ink-100 text-sm font-semibold text-ink-600">{{ $person->initials() }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="font-medium">{{ $person->name }} @if($person->callsign)<span class="font-mono text-ink-500">· {{ $person->callsign }}</span>@endif</div>
                                <div class="text-xs text-ink-400">{{ $person->email }}@unless($person->is_active) · <span class="text-red-600">account deactivated</span>@endunless</div>
                            </div>
                            <form method="POST" action="{{ route('club.settings.team.role', ['user' => $person]) }}" class="flex items-center gap-2">
                                @csrf @method('PUT')
                                <select name="role" class="input w-36 py-1.5" onchange="this.form.submit()">
                                    @foreach (\App\Enums\Role::cases() as $r)
                                        <option value="{{ $r->value }}" @selected($person->pivot->role === $r->value)>{{ $r->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <form method="POST" action="{{ route('club.settings.team.remove', ['user' => $person]) }}" onsubmit="return confirm('Remove {{ $person->name }} from {{ $club->short_name }}?')">
                                @csrf @method('DELETE')
                                <button class="text-ink-300 hover:text-red-600" title="Remove from club"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-ink-500">No one yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card p-6" x-data="{ more: {{ $errors->has('name') || $errors->has('password') ? 'true' : 'false' }} }">
                <h3 class="font-semibold">Add someone</h3>
                <p class="text-sm text-ink-500">If they already have a {{ config('platform.short_name') }} account, their email is enough. Otherwise fill in the rest and give them the temporary password privately.</p>
                <form method="POST" action="{{ route('club.settings.team.add') }}" class="mt-5 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-field name="email" label="Email" type="email" required class="sm:col-span-2" />
                        <x-field name="role" label="Role">
                            <select id="role" name="role" class="input">
                                @foreach (\App\Enums\Role::cases() as $r)
                                    <option value="{{ $r->value }}" @selected(old('role', 'net_control') === $r->value)>{{ $r->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    </div>
                    <button type="button" class="block text-sm font-medium text-signal-600" @click="more = !more" x-show="!more">New to {{ config('platform.short_name') }}? Add their details</button>
                    <div x-show="more" x-cloak class="grid gap-4 sm:grid-cols-2">
                        <x-field name="name" label="Full name" />
                        <x-field name="callsign" label="Callsign" input-class="font-mono uppercase" />
                        <x-field name="password" label="Temporary password" type="password" autocomplete="new-password" hint="12+ characters, upper & lower case, a number." />
                        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" />
                    </div>
                    <button class="btn-primary">Give access</button>
                </form>
                <dl class="mt-6 grid gap-3 border-t border-ink-100 pt-4 text-xs sm:grid-cols-3">
                    @foreach (\App\Enums\Role::cases() as $r)
                        <div><dt class="font-semibold text-ink-700">{{ $r->label() }}</dt><dd class="text-ink-500">{{ $r->description() }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </section>
    </div>
</x-layouts.app>
