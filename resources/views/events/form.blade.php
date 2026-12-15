@php
    $editing = $event->exists;
    $r = old('repeat', $rule ?? []);
    $freq = $r['freq'] ?? 'none';
    $allDay = (bool) old('all_day', $event->all_day);
    $ends = $r['ends'] ?? (! empty($r['count']) ? 'count' : 'until');
    $sid = old('scope_id', $event->club_id ?? 'statewide');
@endphp
<x-layouts.app :title="$editing ? 'Edit event' : 'Add an event'">
    <div class="mx-auto max-w-4xl">
        <a href="{{ $editing ? route('events.show', $event) : route('events.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Back</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $editing ? 'Edit event' : 'Add an event' }}</h1>

        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ $editing ? route('events.update', $event) : route('events.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6"
              x-data="{
                  allDay: {{ $allDay ? 'true' : 'false' }},
                  start: @js(old('start_date', $event->starts_at?->format('Y-m-d'))),
                  freq: @js($freq),
                  ends: @js($ends),
                  scope: @js(old('scope', $editing && $event->series_id ? 'this' : 'following')),
                  sid: @js((string) $sid),
                  rsvp: {{ old('rsvp_enabled', $event->rsvp_enabled) ? 'true' : 'false' }},
                  cover: @js($event->coverUrl()), removeCover: false,
                  get startDate() { return this.start ? new Date(this.start + 'T12:00') : null },
                  get dow() { return this.startDate ? this.startDate.toLocaleDateString('en-US', { weekday: 'long' }) : '' },
                  get nth() {
                      if (!this.startDate) return '';
                      const d = this.startDate, n = Math.floor((d.getDate() - 1) / 7) + 1;
                      const last = d.getDate() + 7 > new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate() && n >= 5;
                      return (last ? 'last' : ['1st', '2nd', '3rd', '4th'][n - 1]) + ' ' + this.dow;
                  },
                  get canRepeat() { return {{ $editing && $event->series_id ? 'true' : 'false' }} ? this.scope === 'following' : true },
              }">
            @csrf
            @if ($editing) @method('PUT') @endif

            @if ($editing && $event->series_id)
                <div class="card flex flex-wrap items-center gap-4 p-4 text-sm">
                    <span class="font-semibold text-ink-900">This event repeats. Change:</span>
                    <label class="flex items-center gap-2"><input type="radio" name="scope" value="this" x-model="scope" class="text-signal-600 focus:ring-signal-500"> Only {{ $event->starts_at->format('M j') }}</label>
                    <label class="flex items-center gap-2"><input type="radio" name="scope" value="following" x-model="scope" class="text-signal-600 focus:ring-signal-500"> This and the following dates</label>
                </div>
            @endif

            <div class="card space-y-5 p-6 sm:p-8">
                <div class="grid gap-5 sm:grid-cols-6">
                    <x-field name="title" label="Title" :value="$event->title" required maxlength="200" class="sm:col-span-6" placeholder="Monthly club meeting" />
                    <x-field name="scope_id" label="Whose event" class="sm:col-span-3">
                        <select id="scope_id" name="scope_id" class="input" x-model="sid">
                            @foreach ($scopes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="category" label="Kind of event" class="sm:col-span-3">
                        <select id="category" name="category" class="input">
                            @foreach ($categories as $key => $cat)
                                <option value="{{ $key }}" @selected(old('category', $event->category) === $key)>{{ $cat['label'] }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <div class="border-t border-ink-100 pt-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-400">When</h2>
                        <label class="flex items-center gap-2 text-sm text-ink-700"><input type="hidden" name="all_day" value="0"><input type="checkbox" name="all_day" value="1" x-model="allDay" class="rounded border-ink-300 text-signal-600 focus:ring-signal-500"> All day</label>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-4">
                        <x-field name="start_date" label="Starts" type="date" required x-model="start" class="sm:col-span-1" />
                        <div class="sm:col-span-1" x-show="!allDay"><label for="start_time" class="label">Time</label><input id="start_time" type="time" name="start_time" value="{{ old('start_time', $event->starts_at?->format('H:i')) }}" class="input" :disabled="allDay"></div>
                        <x-field name="end_date" label="End date" type="date" :value="$event->ends_at && ! $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('Y-m-d') : null" class="sm:col-span-1" hint="Leave blank if it ends the same day." />
                        <div class="sm:col-span-1" x-show="!allDay"><label for="end_time" class="label">Ends at</label><input id="end_time" type="time" name="end_time" value="{{ old('end_time', $event->ends_at?->format('H:i')) }}" class="input" :disabled="allDay">@error('end_time')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                    </div>

                    <div class="mt-5 rounded-xl bg-ink-50 p-4" x-show="canRepeat">
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <span class="font-medium text-ink-700">Repeats</span>
                            <select name="repeat[freq]" x-model="freq" class="input w-auto py-1.5">
                                <option value="none">Does not repeat</option>
                                @foreach (\App\Support\Events\Recurrence::FREQS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <template x-if="freq !== 'none'">
                                <span class="flex items-center gap-2">every <input type="number" name="repeat[interval]" min="1" max="99" value="{{ $r['interval'] ?? 1 }}" class="input w-16 py-1.5">
                                    <span x-text="{ daily: 'day(s)', weekly: 'week(s)', monthly: 'month(s)', yearly: 'year(s)' }[freq]"></span></span>
                            </template>
                        </div>
                        <div x-show="freq === 'weekly'" class="mt-3 flex flex-wrap gap-1.5">
                            @foreach (\App\Support\Events\Recurrence::WEEKDAYS as $i => $d)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="repeat[weekdays][]" value="{{ $i }}" class="peer sr-only" @checked(in_array($i, array_map('intval', $r['weekdays'] ?? []), true))>
                                    <span class="inline-grid size-9 place-items-center rounded-full bg-white text-xs font-semibold text-ink-600 ring-1 ring-ink-200 peer-checked:bg-ink-900 peer-checked:text-white">{{ substr($d, 0, 2) }}</span>
                                </label>
                            @endforeach
                            <span class="self-center text-xs text-ink-400">None picked: same weekday as the start.</span>
                        </div>
                        <div x-show="freq === 'monthly'" class="mt-3 flex flex-wrap gap-4 text-sm text-ink-700">
                            <label class="flex items-center gap-2"><input type="radio" name="repeat[monthly_mode]" value="day" @checked(($r['monthly_mode'] ?? 'day') === 'day') class="text-signal-600 focus:ring-signal-500"> On day <span x-text="startDate?.getDate()"></span></label>
                            <label class="flex items-center gap-2"><input type="radio" name="repeat[monthly_mode]" value="nth" @checked(($r['monthly_mode'] ?? '') === 'nth') class="text-signal-600 focus:ring-signal-500"> On the <span x-text="nth"></span></label>
                        </div>
                        <div x-show="freq !== 'none'" class="mt-3 flex flex-wrap items-center gap-3 text-sm text-ink-700">
                            <span>Ends</span>
                            <label class="flex items-center gap-2"><input type="radio" name="repeat[ends]" value="until" x-model="ends" class="text-signal-600 focus:ring-signal-500"> on</label>
                            <input type="date" name="repeat[until]" value="{{ $r['until'] ?? '' }}" class="input w-auto py-1.5" :disabled="ends !== 'until'">
                            <label class="flex items-center gap-2"><input type="radio" name="repeat[ends]" value="count" x-model="ends" class="text-signal-600 focus:ring-signal-500"> after</label>
                            <input type="number" name="repeat[count]" min="1" max="200" value="{{ $r['count'] ?? 10 }}" class="input w-20 py-1.5" :disabled="ends !== 'count'"> times
                        </div>
                        <p x-show="freq !== 'none'" class="mt-2 text-xs text-ink-400">Each date gets its own page, so you can change or cancel one without touching the rest. Up to two years ahead.</p>
                    </div>
                </div>

                <div class="border-t border-ink-100 pt-5">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-400">Where</h2>
                    <div class="grid gap-5 sm:grid-cols-6">
                        <x-field name="location_name" label="Place" :value="$event->location_name" class="sm:col-span-3" placeholder="Fairfield Public Library, Room B" />
                        <x-field name="address" label="Address" :value="$event->address" class="sm:col-span-3" placeholder="1080 Old Post Rd, Fairfield, CT" />
                        <x-field name="on_air" label="On the air" :value="$event->on_air" class="sm:col-span-3" input-class="font-mono" placeholder="146.520 FM · W1XYZ rptr PL 100.0" hint="Frequency, repeater or talkgroup, if there's an on-air part." />
                        <x-field name="online_url" label="Online link" type="url" :value="$event->online_url" class="sm:col-span-3" placeholder="https://zoom.us/j/…" />
                    </div>
                </div>

                <div class="border-t border-ink-100 pt-5">
                    <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-ink-400">Details</h2>
                    <div class="space-y-5">
                        <x-field name="summary" label="Short summary" :value="$event->summary" maxlength="300" hint="One or two lines for the calendar and widgets." />
                        <div>
                            <label class="label">Description</label>
                            <x-rich-editor name="description" :value="old('description', $event->description)" placeholder="Agenda, directions, what to bring…" />
                        </div>
                        <x-field name="contact" label="Contact" :value="$event->contact" placeholder="Jane Doe, KC1ABC, jane@example.org" />
                        <div>
                            <label class="label">Picture</label>
                            <template x-if="cover && !removeCover">
                                <div class="relative mb-2 w-64"><img :src="cover" class="aspect-[3/1] w-full rounded-lg object-cover">
                                    <button type="button" class="absolute right-2 top-2 grid size-6 place-items-center rounded-full bg-ink-950/70 text-white" @click="removeCover = true; cover = null; $refs.cover.value = ''"><x-icon name="x" class="size-3.5" /></button></div>
                            </template>
                            <input type="hidden" name="remove_cover" :value="removeCover ? 1 : 0">
                            <input type="file" name="cover" accept="image/*" x-ref="cover" @change="const f = $event.target.files[0]; if (f) { cover = URL.createObjectURL(f); removeCover = false }"
                                   class="block text-sm text-ink-500 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-ink-700 hover:file:bg-ink-200">
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 border-t border-ink-100 pt-5 sm:grid-cols-2">
                    <div class="space-y-3">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-400">Audience</h2>
                        <select name="visibility" class="input">
                            @foreach (\App\Models\Event::VISIBILITIES as $value => $label)
                                <option value="{{ $value }}" @selected(old('visibility', $event->visibility) === $value) @if ($value === 'club') :disabled="sid === 'statewide'" @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="is_published" value="0">
                        <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $event->is_published)) class="rounded border-ink-300 text-signal-600 focus:ring-signal-500"> Show it on the calendar (untick to keep it a draft)</label>
                        @if ($editing)
                            <input type="hidden" name="is_cancelled" value="0">
                            <label class="flex items-center gap-2 text-sm text-red-700"><input type="checkbox" name="is_cancelled" value="1" @checked(old('is_cancelled', $event->is_cancelled)) class="rounded border-ink-300 text-red-600 focus:ring-red-500"> Cancelled (stays on the calendar, crossed out)</label>
                        @endif
                    </div>
                    <div class="space-y-3">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-400">Replies</h2>
                        <input type="hidden" name="rsvp_enabled" value="0">
                        <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="rsvp_enabled" value="1" x-model="rsvp" class="rounded border-ink-300 text-signal-600 focus:ring-signal-500"> Ask people if they're coming</label>
                        <div x-show="rsvp" class="flex items-center gap-2 text-sm text-ink-700">Limit to <input type="number" name="capacity" min="1" value="{{ old('capacity', $event->capacity) }}" class="input w-24 py-1.5" placeholder="no limit"> people</div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ $editing ? route('events.show', $event) : route('events.index') }}" class="btn-ghost">Cancel</a>
                <button class="btn-primary">{{ $editing ? 'Save changes' : 'Add to calendar' }}</button>
            </div>
        </form>

        @if ($editing)
            <form method="POST" action="{{ route('events.destroy', $event) }}" class="mt-8 flex flex-wrap items-center justify-end gap-3 text-sm" onsubmit="return confirm('Delete? This cannot be undone.')">
                @csrf @method('DELETE')
                @if ($event->series_id)
                    <select name="scope" class="input w-auto py-1.5">
                        <option value="this">Only {{ $event->starts_at->format('M j') }}</option>
                        <option value="following">This and following dates</option>
                        <option value="all">Every date in the series</option>
                    </select>
                @endif
                <button class="font-medium text-red-600 hover:text-red-700">Delete event</button>
            </form>
        @endif
    </div>
</x-layouts.app>
