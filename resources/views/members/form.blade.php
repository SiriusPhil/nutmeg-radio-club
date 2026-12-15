<x-layouts.app :title="$member->exists ? 'Edit member' : 'Add member'">
    <div class="mx-auto max-w-3xl">
        <a href="{{ $member->exists ? route('members.show', $member) : route('members.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Back</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $member->exists ? 'Edit '.$member->callsign : 'Add a member' }}</h1>

        <form method="POST" action="{{ $member->exists ? route('members.update', $member) : route('members.store') }}" class="card mt-6 space-y-8 p-6 sm:p-8"
              x-data="{ busy: false, async lookup() {
                  const call = $refs.call.value.trim().toUpperCase();
                  if (call.length < 3 || $refs.first.value) return;
                  this.busy = true;
                  try {
                      const r = await fetch('{{ url('/callsigns') }}/' + encodeURIComponent(call), { headers: { Accept: 'application/json' } });
                      const d = await r.json();
                      if (d.found) {
                          const [first, ...rest] = (d.full_name || '').split(' ');
                          $refs.first.value ||= d.name || first || '';
                          $refs.last.value ||= rest.join(' ');
                          const [city, state] = (d.location || '').split(', ');
                          $refs.city.value ||= city || '';
                          $refs.state.value ||= state || '';
                          $refs.cls.value ||= d.license_class || '';
                      }
                  } finally { this.busy = false; }
              } }">
            @csrf
            @if ($member->exists) @method('PUT') @endif

            <div class="grid gap-5 sm:grid-cols-6">
                <x-field name="callsign" label="Callsign" :value="$member->callsign" required class="sm:col-span-2" input-class="font-mono uppercase" x-ref="call" x-on:blur="lookup()" autofocus />
                <div class="flex items-end pb-2 text-xs text-ink-400 sm:col-span-4"><span x-show="busy">Looking up…</span><span x-show="!busy">Tab out of the callsign to fill in name and location.</span></div>
                <x-field name="first_name" label="First name (as they go by)" :value="$member->first_name" class="sm:col-span-3" x-ref="first" />
                <x-field name="last_name" label="Last name" :value="$member->last_name" class="sm:col-span-3" x-ref="last" />
                <x-field name="email" label="Email" type="email" :value="$member->email" class="sm:col-span-3" />
                <x-field name="phone" label="Phone" :value="$member->phone" class="sm:col-span-3" />
                <x-field name="city" label="City" :value="$member->city" class="sm:col-span-3" x-ref="city" />
                <x-field name="state" label="State" :value="$member->state" class="sm:col-span-1" x-ref="state" />
                <x-field name="license_class" label="License class" :value="$member->license_class" class="sm:col-span-2" x-ref="cls" />
            </div>

            <div class="border-t border-ink-100 pt-8">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-400">Membership</h2>
                <div class="grid gap-5 sm:grid-cols-6">
                    <x-field name="membership_type" label="Type" class="sm:col-span-2">
                        <select id="membership_type" name="membership_type" class="input">
                            @foreach (\App\Models\Member::TYPES as $t)
                                <option @selected(old('membership_type', $member->membership_type) === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="status" label="Status" class="sm:col-span-2">
                        <select id="status" name="status" class="input">
                            @foreach (\App\Models\Member::STATUSES as $k => $label)
                                <option value="{{ $k }}" @selected(old('status', $member->status) === $k)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <div class="flex items-end pb-2 sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="arrl_member" value="0">
                            <input type="checkbox" name="arrl_member" value="1" @checked(old('arrl_member', $member->arrl_member)) class="size-4 rounded border-ink-300 text-signal-500 focus:ring-signal-500">
                            ARRL member
                        </label>
                    </div>
                    <x-field name="member_since" label="Member since" type="date" :value="optional($member->member_since)->format('Y-m-d')" class="sm:col-span-3" />
                    <x-field name="dues_paid_through" label="Dues paid through" type="date" :value="optional($member->dues_paid_through)->format('Y-m-d')" class="sm:col-span-3" />
                    <x-field name="notes" label="Notes" class="sm:col-span-6">
                        <textarea id="notes" name="notes" rows="3" class="input">{{ old('notes', $member->notes) }}</textarea>
                    </x-field>
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-ink-100 pt-6">
                <a href="{{ $member->exists ? route('members.show', $member) : route('members.index') }}" class="btn-ghost">Cancel</a>
                <button class="btn-primary">{{ $member->exists ? 'Save' : 'Add member' }}</button>
            </div>
        </form>

        @if ($member->exists)
            <form method="POST" action="{{ route('members.destroy', $member) }}" class="mt-6 text-right" onsubmit="return confirm('Remove {{ $member->callsign }} from the member list? Their net check-ins are kept. Consider marking them Lapsed instead.')">
                @csrf @method('DELETE')
                <button class="text-sm font-medium text-red-600 hover:text-red-700">Remove from member list</button>
            </form>
        @endif
    </div>
</x-layouts.app>
