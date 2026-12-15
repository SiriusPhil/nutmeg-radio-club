<x-layouts.app :title="$event->title">
    <div class="mx-auto max-w-4xl">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('events.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Calendar</a>
            @if ($event->canBeManagedBy(auth()->user()))
                <a href="{{ route('events.edit', $event) }}" class="btn-ghost py-1.5"><x-icon name="pencil" class="size-4" /> Edit</a>
            @endif
        </div>

        @if ($event->is_cancelled)
            <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700 ring-1 ring-red-200">This event is cancelled.</div>
        @elseif (! $event->is_published)
            <div class="mt-4 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-800 ring-1 ring-sky-200">Draft: only people who can edit it see this event.</div>
        @endif

        <div class="card mt-4 overflow-hidden">
            @if ($event->coverUrl())
                <img src="{{ $event->coverUrl() }}" alt="" class="aspect-[3/1] w-full object-cover">
            @else
                <div class="h-2" style="background: {{ $event->color() }}"></div>
            @endif
            <div class="grid gap-8 p-6 sm:p-8 md:grid-cols-[1fr_16rem]">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="badge text-white" style="background: {{ $event->color() }}">{{ $event->categoryLabel() }}</span>
                        <span class="font-medium text-ink-500">{{ $event->club?->name ?? config('platform.name') }}</span>
                    </div>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink-950 sm:text-4xl {{ $event->is_cancelled ? 'line-through decoration-red-400' : '' }}">{{ $event->title }}</h1>
                    @if ($event->summary)
                        <p class="mt-3 text-lg text-ink-500">{{ $event->summary }}</p>
                    @endif

                    <dl class="mt-6 space-y-3 text-sm">
                        <div class="flex gap-3"><dt><x-icon name="calendar" class="size-5 text-ink-400" /></dt><dd class="font-semibold text-ink-900">{{ $event->whenLabel() }}
                            @if ($event->series)<div class="font-normal text-ink-500">{{ $event->series->describe($event->series->events->first()) }}</div>@endif
                        </dd></div>
                        @if ($event->locationLabel())
                            <div class="flex gap-3"><dt><x-icon name="map-pin" class="size-5 text-ink-400" /></dt><dd class="text-ink-800">{{ $event->location_name }}@if ($event->address)<div class="text-ink-500">{{ $event->address }}</div>@endif
                                <a href="{{ $event->mapUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-signal-600">Map ↗</a></dd></div>
                        @endif
                        @if ($event->on_air)
                            <div class="flex gap-3"><dt><x-icon name="radio" class="size-5 text-ink-400" /></dt><dd class="font-mono text-ink-800">{{ $event->on_air }}</dd></div>
                        @endif
                        @if ($event->online_url)
                            <div class="flex gap-3"><dt><x-icon name="video" class="size-5 text-ink-400" /></dt><dd><a href="{{ $event->online_url }}" target="_blank" rel="noopener nofollow" class="font-medium text-signal-600 hover:underline">Join online ↗</a></dd></div>
                        @endif
                        @if ($event->contact)
                            <div class="flex gap-3"><dt><x-icon name="user" class="size-5 text-ink-400" /></dt><dd class="text-ink-800">{{ $event->contact }}</dd></div>
                        @endif
                    </dl>

                    @if ($event->description)
                        <div class="prose prose-ink mt-8 max-w-none border-t border-ink-100 pt-8">{!! $event->description !!}</div>
                    @endif
                </div>

                <aside class="space-y-4">
                    <a href="{{ route('events.ics', $event) }}" class="btn-ghost w-full"><x-icon name="calendar" class="size-4" /> Add to my calendar</a>

                    @if ($event->rsvp_enabled)
                        @php($going = $event->goingCount())
                        <div class="rounded-xl bg-ink-50 p-4">
                            <div class="flex items-baseline justify-between">
                                <h3 class="text-sm font-semibold text-ink-900">Are you going?</h3>
                                <span class="text-xs text-ink-500">{{ $going }}{{ $event->capacity ? ' of '.$event->capacity : '' }} going</span>
                            </div>
                            @if (! $event->is_cancelled)
                                <form method="POST" action="{{ route('events.rsvp', $event) }}" class="mt-3 space-y-3" x-data="{ r: @js(old('response', $mine?->response)) }">
                                    @csrf
                                    <div class="grid grid-cols-3 gap-1 rounded-lg bg-white p-1 ring-1 ring-ink-200">
                                        @foreach (\App\Models\EventRsvp::RESPONSES as $value => $label)
                                            <label class="cursor-pointer rounded-md px-1 py-1.5 text-center text-xs font-semibold" :class="r === '{{ $value }}' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-50'">
                                                <input type="radio" name="response" value="{{ $value }}" class="sr-only" x-model="r">{{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <div x-show="r === 'going'" class="flex items-center gap-2 text-sm text-ink-600">
                                        Bringing <input type="number" name="guests" min="0" max="10" value="{{ old('guests', $mine?->guests ?? 0) }}" class="input w-16 py-1"> guests
                                    </div>
                                    <input name="note" value="{{ old('note', $mine?->note) }}" maxlength="200" class="input py-1.5" placeholder="Note (optional)">
                                    @error('response')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    <button class="btn-dark w-full py-1.5" :disabled="!r">{{ $mine ? 'Update my reply' : 'Send reply' }}</button>
                                </form>
                            @endif
                        </div>
                        @if ($rsvps->isNotEmpty())
                            <div>
                                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Replies</h3>
                                <ul class="space-y-1.5 text-sm">
                                    @foreach ($rsvps as $r)
                                        <li class="flex items-center gap-2">
                                            <span class="size-2 rounded-full {{ ['going' => 'bg-emerald-500', 'maybe' => 'bg-amber-400', 'no' => 'bg-ink-300'][$r->response] }}"></span>
                                            <span class="truncate text-ink-800">{{ $r->user->name }}</span>
                                            @if ($r->user->callsign)<span class="font-mono text-xs text-ink-400">{{ $r->user->callsign }}</span>@endif
                                            @if ($r->guests)<span class="text-xs text-ink-400">+{{ $r->guests }}</span>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endif

                    @if ($more->isNotEmpty())
                        <div>
                            <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Next dates</h3>
                            <ul class="space-y-1 text-sm">
                                @foreach ($more as $m)
                                    <li><a href="{{ route('events.show', $m) }}" class="text-ink-700 hover:text-signal-600 {{ $m->is_cancelled ? 'line-through opacity-60' : '' }}">{{ $m->starts_at->format('D, M j') }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="text-xs text-ink-400">Added by {{ $event->author?->name ?? 'a former member' }}</p>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.app>
