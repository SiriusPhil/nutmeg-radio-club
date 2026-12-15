@php
    $scopeIds = array_merge(['statewide'], $clubs->pluck('id')->map(fn ($id) => (string) $id)->all());
@endphp
<x-layouts.app title="Calendar">
    <div x-data="eventCalendar({ feedUrl: '{{ route('events.feed') }}', createUrl: {{ $canPublish ? "'".route('events.create')."'" : 'null' }}, scopes: @js($scopeIds), categories: @js(array_keys($categories)) })">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Calendar</h1>
                <p class="mt-1 text-ink-500">Meetings, nets, hamfests, VE sessions and more, from your clubs and around the state.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('calendar.subscribe') }}" class="btn-ghost"><x-icon name="rss" class="size-4" /> Subscribe</a>
                @if ($canPublish)
                    <a href="{{ route('events.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add event</a>
                @endif
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1fr_17rem]">
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-ink-100 px-4 py-3">
                    <div class="flex items-center">
                        <button type="button" class="grid size-8 place-items-center rounded-lg text-ink-500 hover:bg-ink-100" @click="prev()" title="Previous"><x-icon name="chevron-left" class="size-5" /></button>
                        <button type="button" class="grid size-8 place-items-center rounded-lg text-ink-500 hover:bg-ink-100" @click="next()" title="Next"><x-icon name="chevron-right" class="size-5" /></button>
                    </div>
                    <h2 class="text-lg font-bold" x-text="title"></h2>
                    <span x-show="loading" class="text-xs text-ink-400">Loading…</span>
                    <button type="button" class="btn-ghost ml-auto py-1.5 text-xs" @click="today()">Today</button>
                    <div class="flex rounded-lg bg-ink-100 p-0.5 text-xs font-semibold">
                        @foreach (['dayGridMonth' => 'Month', 'timeGridWeek' => 'Week', 'listMonth' => 'List'] as $v => $label)
                            <button type="button" class="rounded-md px-3 py-1.5" :class="view === '{{ $v }}' ? 'bg-white text-ink-900 shadow-sm' : 'text-ink-500 hover:text-ink-700'" @click="setView('{{ $v }}')">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="p-2 sm:p-4" x-ref="calendar"></div>
            </div>

            <aside class="space-y-6">
                <div class="card p-5">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-400">Clubs</h3>
                        <button type="button" class="text-xs font-medium text-signal-600" @click="all('scopes')">All</button>
                    </div>
                    <div class="space-y-1">
                        <label class="group flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" class="rounded border-ink-300 text-ink-900 focus:ring-ink-500" :checked="scopes.includes('statewide')" @change="toggle('scopes', 'statewide')">
                            <span class="flex-1">{{ config('platform.short_name') }} (statewide)</span>
                            <button type="button" class="hidden text-xs text-ink-400 group-hover:inline" @click.prevent="only('scopes', 'statewide')">only</button>
                        </label>
                        @foreach ($clubs as $c)
                            <label class="group flex items-center gap-2 text-sm text-ink-700">
                                <input type="checkbox" class="rounded border-ink-300 text-ink-900 focus:ring-ink-500" :checked="scopes.includes('{{ $c->id }}')" @change="toggle('scopes', '{{ $c->id }}')">
                                <span class="flex-1 truncate">{{ $c->short_name }}</span>
                                <button type="button" class="hidden text-xs text-ink-400 group-hover:inline" @click.prevent="only('scopes', '{{ $c->id }}')">only</button>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="card p-5">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-400">Kinds</h3>
                        <button type="button" class="text-xs font-medium text-signal-600" @click="all('categories')">All</button>
                    </div>
                    <div class="space-y-1">
                        @foreach ($categories as $key => $cat)
                            <label class="group flex items-center gap-2 text-sm text-ink-700">
                                <input type="checkbox" class="rounded border-ink-300 focus:ring-ink-500" style="color: {{ $cat['color'] }}" :checked="categories.includes('{{ $key }}')" @change="toggle('categories', '{{ $key }}')">
                                <span class="size-2.5 rounded-full" style="background: {{ $cat['color'] }}"></span>
                                <span class="flex-1">{{ $cat['label'] }}</span>
                                <button type="button" class="hidden text-xs text-ink-400 group-hover:inline" @click.prevent="only('categories', '{{ $key }}')">only</button>
                            </label>
                        @endforeach
                    </div>
                </div>

                @if ($upcoming->isNotEmpty())
                    <div class="card p-5">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-400">Coming up</h3>
                        <ul class="space-y-3">
                            @foreach ($upcoming as $e)
                                <li>
                                    <a href="{{ route('events.show', $e) }}" class="group flex gap-3">
                                        <div class="w-10 shrink-0 text-center">
                                            <div class="text-[10px] font-bold uppercase" style="color: {{ $e->color() }}">{{ $e->starts_at->format('M') }}</div>
                                            <div class="text-lg font-bold leading-none text-ink-900">{{ $e->starts_at->format('j') }}</div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate text-sm font-semibold text-ink-900 group-hover:text-signal-600 {{ $e->is_cancelled ? 'line-through opacity-60' : '' }}">{{ $e->title }}</div>
                                            <div class="truncate text-xs text-ink-400">{{ $e->all_day ? 'All day' : $e->starts_at->format('g:i a') }} · {{ $e->scopeLabel() }}</div>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
