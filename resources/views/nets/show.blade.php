@php
    $canEdit = auth()->user()->can('run-nets', $currentClub);
    $config = [
        'canEdit' => $canEdit,
        'canLog' => $canEdit && $net->isOpen(),
        'canManageMembers' => auth()->user()->can('manage-members', $currentClub),
        'isOpen' => $net->isOpen(),
        'checkIns' => $checkIns,
        'urls' => [
            'store' => route('nets.check-ins.store', $net),
            'item' => route('nets.check-ins.update', [$net, '__ID__']),
            'refresh' => route('nets.check-ins.refresh', [$net, '__ID__']),
            'lookup' => route('callsigns.show', '__CALL__'),
            'memberQuick' => route('members.quick'),
        ],
    ];
@endphp
<x-layouts.app :title="$net->name">
<div x-data="netLogger(@js($config))"
     @keydown.window.ctrl.enter.prevent="canLog && acknowledgeAll()"
     @keydown.window.meta.enter.prevent="canLog && acknowledgeAll()">

    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('nets.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← All nets</a>
            <h1 class="mt-2 flex flex-wrap items-center gap-3 text-2xl font-bold tracking-tight">
                {{ $net->name }}
                @if ($net->isOpen())
                    <span class="badge bg-emerald-100 text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span> Open</span>
                @else
                    <span class="badge bg-ink-100 text-ink-600">Closed {{ $net->closed_at->format('M j, g:i a') }}</span>
                @endif
            </h1>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <span class="badge bg-white px-3 py-1 text-ink-700 ring-1 ring-ink-200"><x-icon name="calendar" class="size-3.5 text-ink-400" /> {{ $net->net_date->format('D, M j, Y') }}@if($net->start_time) · {{ \Illuminate\Support\Carbon::parse($net->start_time)->format('g:i a') }}@endif</span>
                <span class="badge bg-white px-3 py-1 font-mono text-ink-700 ring-1 ring-ink-200"><x-icon name="radio" class="size-3.5 text-ink-400" /> {{ $net->frequencyLabel() }}</span>
                <span class="badge bg-signal-50 px-3 py-1 text-signal-700 ring-1 ring-signal-200">{{ $net->mode }}</span>
                <span class="badge bg-white px-3 py-1 text-ink-700 ring-1 ring-ink-200">Sponsor: {{ $net->sponsor }}</span>
                @if ($net->net_control_callsign)
                    <span class="badge bg-white px-3 py-1 text-ink-700 ring-1 ring-ink-200">NCS: <span class="font-mono font-semibold">{{ $net->net_control_callsign }}</span> {{ $net->net_control_name }}</span>
                @endif
                @if ($net->repeater)
                    <span class="badge bg-white px-3 py-1 text-ink-700 ring-1 ring-ink-200">{{ $net->repeater }}</span>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('nets.report', $net) }}" target="_blank" class="btn-ghost"><x-icon name="download" class="size-4" /> PDF report</a>
            <a href="{{ route('nets.export', $net) }}" class="btn-ghost">CSV</a>
            @if ($canEdit)
                <a href="{{ route('nets.edit', $net) }}" class="btn-ghost"><x-icon name="pencil" class="size-4" /> Edit</a>
                @if ($net->isOpen())
                    <form method="POST" action="{{ route('nets.close', $net) }}">@csrf<button class="btn-dark">Close net</button></form>
                @else
                    <form method="POST" action="{{ route('nets.reopen', $net) }}">@csrf<button class="btn-ghost">Reopen</button></form>
                @endif
            @endif
        </div>
    </div>

    {{-- Live logger --}}
    @if ($config['canLog'])
        <div class="grid gap-6 lg:grid-cols-5">
            <section class="rounded-2xl bg-ink-950 p-6 text-white shadow-xl lg:col-span-3">
                <label for="call" class="text-xs font-semibold uppercase tracking-widest text-ink-400">Next check-in</label>
                <input id="call" x-ref="call" x-model="call" @input="onInput()" @keydown="onKeydown($event)"
                       autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="W1ABC"
                       class="mt-2 block w-full rounded-xl border-0 bg-white/5 px-5 py-4 font-mono text-4xl font-bold uppercase tracking-wider text-white ring-1 ring-white/10 placeholder:text-white/15 focus:ring-2 focus:ring-signal-500">

                <div class="mt-4 min-h-[4.5rem]">
                    <div x-show="preview.status === 'found'" x-cloak>
                        <div class="text-3xl font-bold text-amber-300" x-text="preview.name || preview.full_name"></div>
                        <div class="mt-1 text-sm text-ink-300">
                            <span x-text="preview.full_name"></span><span x-show="preview.location"> · <span x-text="preview.location"></span></span><span x-show="preview.license_class"> · <span x-text="preview.license_class"></span></span>
                        </div>
                    </div>
                    <div x-show="preview.status === 'loading'" x-cloak class="flex items-center gap-2 pt-2 text-ink-400">
                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
                        Looking up…
                    </div>
                    <div x-show="preview.status === 'notfound'" x-cloak class="pt-2 text-amber-300">No license record found. You can still log it and type the name in.</div>
                    <div x-show="preview.status === 'error'" x-cloak class="pt-2 text-amber-300">Lookup unavailable right now. You can still log it.</div>
                    <div x-show="['idle','typing'].includes(preview.status) && lastEntry" x-cloak class="pt-1">
                        <div class="text-xs font-semibold uppercase tracking-widest text-ink-500">Just logged <span class="text-ink-600" x-text="'· #' + checkIns.filter(c => c.state !== 'error').length"></span></div>
                        <div class="mt-1 flex flex-wrap items-baseline gap-x-3">
                            <span class="font-mono text-2xl font-bold text-white" x-text="lastEntry?.callsign"></span>
                            <span class="text-3xl font-bold text-amber-300" x-text="lastEntry?.name || (lastEntry?.state === 'saving' ? 'looking up…' : 'name unknown')"></span>
                            <span x-show="lastEntry?.first_time" class="badge bg-amber-400/15 text-amber-200"><x-icon name="star" class="size-3" /> First check-in, welcome them!</span>
                        </div>
                        <div class="mt-1 text-sm text-ink-400"><span x-text="lastEntry?.full_name"></span><span x-show="lastEntry?.location"> · <span x-text="lastEntry?.location"></span></span></div>
                    </div>
                    <div x-show="['idle','typing'].includes(preview.status)" class="pt-4 text-sm text-ink-500">
                        Type a callsign, press <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs text-ink-200">Tab</kbd> or <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs text-ink-200">Enter</kbd> to log it. <kbd class="rounded bg-white/10 px-1.5 py-0.5 font-mono text-xs text-ink-200">Esc</kbd> clears.
                    </div>
                </div>

                <div x-show="notice" x-cloak x-transition
                     :class="{ 'bg-red-500/15 text-red-200 ring-red-500/30': notice?.type === 'error', 'bg-amber-500/15 text-amber-200 ring-amber-500/30': notice?.type === 'warn', 'bg-white/10 text-white ring-white/20': notice?.type === 'info' }"
                     class="mt-2 rounded-lg px-4 py-2 text-sm ring-1" x-text="notice?.message"></div>
            </section>

            {{-- Read-back queue --}}
            <section class="card flex flex-col lg:col-span-2">
                <div class="flex items-center justify-between border-b border-ink-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold">To acknowledge</h2>
                        <p class="text-xs text-ink-400">Read these back on the air</p>
                    </div>
                    <button class="btn-primary px-3 py-1.5 text-xs" @click="acknowledgeAll()" :disabled="pending.length === 0" title="Ctrl/⌘ + Enter">
                        <x-icon name="check" class="size-4" /> All acknowledged
                    </button>
                </div>
                <ul class="max-h-80 flex-1 divide-y divide-ink-100 overflow-y-auto">
                    <template x-for="entry in pending" :key="entry.id">
                        <li class="flex cursor-pointer items-center gap-3 px-5 py-3 hover:bg-ink-50" @click="toggleAck(entry)" title="Click when acknowledged">
                            <span class="font-mono text-xl font-bold" x-text="entry.callsign"></span>
                            <span class="flex-1 truncate text-xl" :class="entry.name ? 'text-ink-800' : 'text-ink-300 italic text-base'" x-text="entry.name || (entry.state === 'saving' ? 'looking up…' : 'name unknown')"></span>
                            <span x-show="entry.member" class="badge bg-emerald-100 text-emerald-700">Member</span>
                            <span x-show="entry.first_time" class="badge bg-signal-100 text-signal-700"><x-icon name="star" class="size-3" /> New</span>
                        </li>
                    </template>
                    <li x-show="pending.length === 0" class="px-5 py-10 text-center text-sm text-ink-400">Everyone's been acknowledged.</li>
                </ul>
            </section>
        </div>
    @endif

    {{-- Full log --}}
    <section class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-ink-100 px-6 py-4">
            <h2 class="font-semibold">Check-in log</h2>
            <div class="flex gap-4 text-sm text-ink-500">
                <span><span class="font-semibold tabular-nums text-ink-900" x-text="checkIns.filter(c => c.state !== 'error').length"></span> stations</span>
                <span><span class="font-semibold tabular-nums text-ink-900" x-text="checkIns.filter(c => c.member).length"></span> members</span>
                <span><span class="font-semibold tabular-nums text-ink-900" x-text="checkIns.filter(c => c.first_time).length"></span> first-timers</span>
            </div>
        </div>
        <div class="max-h-[32rem] overflow-y-auto" x-ref="log">
            <table class="min-w-full divide-y divide-ink-100">
                <thead class="sticky top-0 bg-white">
                    <tr>
                        <th class="th w-10">#</th>
                        <th class="th w-16">Time</th>
                        <th class="th">Callsign</th>
                        <th class="th">Name</th>
                        <th class="th hidden md:table-cell">Location</th>
                        <th class="th hidden lg:table-cell">Remarks</th>
                        <th class="th w-24 text-center">Ack'd</th>
                        <th class="th w-16" x-show="canEdit"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    <template x-for="(entry, i) in checkIns" :key="entry.id">
                        <tr class="group transition-colors duration-700" :class="{ 'bg-signal-50': highlightId === entry.id || editing?.id === entry.id, 'bg-red-50': entry.state === 'error', 'opacity-60': entry.state === 'saving' }">
                            <td class="td tabular-nums text-ink-400" x-text="i + 1"></td>
                            <td class="td tabular-nums text-ink-500" x-text="entry.time"></td>

                            {{-- Edit mode --}}
                            <template x-if="editing?.id === entry.id">
                                <td class="td" colspan="4" @keydown.enter.prevent="saveEdit(entry)" @keydown.escape.prevent="cancelEdit()">
                                    <div class="grid gap-2 sm:grid-cols-[8rem_1fr_1fr_1.5fr]">
                                        <input :id="`edit-${entry.id}-callsign`" x-model="editing.callsign" class="input py-1.5 font-mono font-bold uppercase" placeholder="Callsign" aria-label="Callsign">
                                        <input :id="`edit-${entry.id}-name`" x-model="editing.name" class="input py-1.5" placeholder="Name" aria-label="Name">
                                        <input :id="`edit-${entry.id}-location`" x-model="editing.location" class="input py-1.5" placeholder="Location" aria-label="Location">
                                        <input :id="`edit-${entry.id}-remarks`" x-model="editing.remarks" class="input py-1.5" placeholder="Remarks" aria-label="Remarks">
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                                        <button type="button" class="btn-primary px-3 py-1 text-xs" @click="saveEdit(entry)" :disabled="editing.saving">Save</button>
                                        <button type="button" class="font-medium text-ink-500 hover:text-ink-700" @click="cancelEdit()">Cancel</button>
                                        <span class="text-ink-400">Enter saves, Esc cancels. Changing the callsign looks the new one up and keeps position #<span x-text="i + 1"></span>.</span>
                                        <span class="font-medium text-red-600" x-show="editing.error" x-text="editing.error"></span>
                                    </div>
                                </td>
                            </template>

                            {{-- Display mode --}}
                            <template x-if="editing?.id !== entry.id">
                                <td class="td">
                                    <button type="button" class="text-left" @click="startEdit(entry, 'callsign')" :class="canEdit ? 'cursor-text' : 'cursor-default'">
                                        <span class="font-mono text-base font-bold text-ink-900" x-text="entry.callsign"></span>
                                    </button>
                                    <template x-if="entry.member">
                                        <a :href="entry.member.url" class="badge ml-1 bg-emerald-100 text-emerald-700 hover:bg-emerald-200" :title="entry.member.type + ' member' + (entry.member.active ? '' : ' (lapsed)')"><x-icon name="user" class="size-3" /> Member</a>
                                    </template>
                                    <template x-if="!entry.member && canManageMembers && entry.state === 'saved'">
                                        <button type="button" class="badge ml-1 hidden bg-white text-ink-400 ring-1 ring-ink-200 hover:text-emerald-700 hover:ring-emerald-300 group-hover:inline-flex focus:inline-flex" @click="addMember(entry)" title="Add to the club member list"><x-icon name="plus" class="size-3" /> Member</button>
                                    </template>
                                    <template x-if="entry.first_time"><span class="badge ml-1 bg-signal-100 text-signal-700">First check-in</span></template>
                                    <template x-if="entry.prior_check_ins > 0"><span class="badge ml-1 bg-ink-100 text-ink-500" x-text="`${entry.prior_check_ins} before`"></span></template>
                                </td>
                            </template>
                            <template x-if="editing?.id !== entry.id">
                                <td class="td">
                                    <button type="button" class="text-left" @click="startEdit(entry, 'name')" :class="canEdit ? 'cursor-text' : 'cursor-default'">
                                        <span class="text-base font-semibold text-ink-900" x-text="entry.name || '—'"></span>
                                        <span class="block text-xs text-ink-400" x-show="entry.full_name && entry.full_name !== entry.name" x-text="entry.full_name"></span>
                                    </button>
                                </td>
                            </template>
                            <template x-if="editing?.id !== entry.id">
                                <td class="td hidden md:table-cell">
                                    <button type="button" class="text-left" @click="startEdit(entry, 'location')" :class="canEdit ? 'cursor-text' : 'cursor-default'" x-text="entry.location || ''"></button>
                                </td>
                            </template>
                            <template x-if="editing?.id !== entry.id">
                                <td class="td hidden lg:table-cell">
                                    <button type="button" class="text-left" @click="startEdit(entry, 'remarks')" x-text="entry.remarks || (canEdit ? 'add note' : '')" :class="entry.remarks ? 'text-ink-500' : 'text-ink-300 text-xs'"></button>
                                </td>
                            </template>

                            <td class="td text-center">
                                <template x-if="entry.state === 'error'">
                                    <button class="text-xs font-semibold text-red-600" @click="retry(entry)">Retry</button>
                                </template>
                                <template x-if="entry.state !== 'error'">
                                    <button type="button" @click="toggleAck(entry)" :disabled="!canEdit"
                                            class="inline-grid size-6 place-items-center rounded-full ring-1 transition"
                                            :class="entry.acknowledged ? 'bg-emerald-500 text-white ring-emerald-500' : 'text-transparent ring-ink-200 hover:ring-emerald-400'">
                                        <x-icon name="check" class="size-3.5" />
                                    </button>
                                </template>
                            </td>
                            <td class="td whitespace-nowrap text-right" x-show="canEdit">
                                <button type="button" class="text-ink-300 hover:text-signal-600" @click="startEdit(entry, 'callsign')" title="Edit" x-show="editing?.id !== entry.id && entry.state === 'saved'"><x-icon name="pencil" class="size-4" /></button>
                                <button type="button" class="ml-2 text-ink-300 hover:text-signal-600 disabled:animate-spin" @click="refreshLookup(entry)" :disabled="entry.refreshing" title="Look up again (replace name and location)" x-show="editing?.id !== entry.id && entry.state === 'saved'"><x-icon name="refresh" class="size-4" /></button>
                                <button type="button" class="ml-2 text-ink-300 hover:text-red-600" @click="remove(entry)" title="Remove"><x-icon name="trash" class="size-4" /></button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="checkIns.length === 0"><td colspan="8" class="px-6 py-14 text-center text-ink-400">No check-ins yet.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    @if ($net->notes)
        <section class="card mt-6 p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-400">Notes</h2>
            <p class="mt-2 whitespace-pre-line text-ink-700">{{ $net->notes }}</p>
        </section>
    @endif
</div>
</x-layouts.app>
