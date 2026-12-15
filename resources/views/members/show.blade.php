<x-layouts.app :title="$member->callsign">
    <a href="{{ route('members.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Members</a>

    <div class="mt-2 mb-8 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="grid size-16 place-items-center rounded-2xl bg-ink-950 font-mono text-lg font-bold text-amber-300">{{ \Illuminate\Support\Str::limit($member->callsign, 6, '') }}</div>
            <div>
                <h1 class="text-2xl font-bold tracking-tight"><span class="font-mono">{{ $member->callsign }}</span> · {{ $member->fullName() }}</h1>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span class="badge bg-ink-100 text-ink-600">{{ $member->membership_type }} member</span>
                    @if ($member->isActive())
                        <span class="badge bg-emerald-100 text-emerald-700">Active</span>
                    @else
                        <span class="badge bg-red-100 text-red-700">Lapsed</span>
                    @endif
                    @if ($member->arrl_member) <span class="badge bg-sky-100 text-sky-700">ARRL</span> @endif
                    @if ($member->license_class) <span class="badge bg-ink-100 text-ink-600">{{ $member->license_class }}</span> @endif
                </div>
            </div>
        </div>
        @can('manage-members', $currentClub)
            <a href="{{ route('members.edit', $member) }}" class="btn-ghost"><x-icon name="pencil" class="size-4" /> Edit</a>
        @endcan
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Net check-ins', $stats['total']],
            ['This year', $stats['this_year']],
            ['Last 90 days', $stats['last_90']],
            ['Nets run as NCS', $stats['as_net_control']],
        ] as [$label, $value])
            <div class="card p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-ink-400">{{ $label }}</div>
                <div class="mt-2 text-3xl font-bold tabular-nums">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-ink-100 px-6 py-4">
                <h2 class="font-semibold">Net activity</h2>
                @if ($stats['first'])
                    <span class="text-sm text-ink-500">First check-in {{ $stats['first']->format('M j, Y') }}</span>
                @endif
            </div>
            <ul class="max-h-[32rem] divide-y divide-ink-100 overflow-y-auto">
                @forelse ($checkIns as $c)
                    <li>
                        <a href="{{ route('nets.show', $c->net) }}" class="flex items-center gap-4 px-6 py-3 hover:bg-ink-50">
                            <div class="w-12 shrink-0 text-center">
                                <div class="text-[11px] font-semibold uppercase text-signal-600">{{ $c->net->net_date->format('M') }}</div>
                                <div class="text-lg font-bold leading-none">{{ $c->net->net_date->format('j') }}</div>
                                <div class="text-[10px] text-ink-400">{{ $c->net->net_date->format('Y') }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">{{ $c->net->name }}</div>
                                <div class="truncate text-sm text-ink-500">{{ $c->net->frequencyLabel() }} · {{ $c->net->mode }}@if($c->callsign !== $member->callsign) · as <span class="font-mono">{{ $c->callsign }}</span>@endif @if($c->remarks) · {{ $c->remarks }}@endif</div>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-ink-500">No net check-ins yet.</li>
                @endforelse
            </ul>
        </section>

        <aside class="card h-fit p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-400">Details</h2>
            <dl class="mt-4 space-y-3 text-sm">
                @foreach ([
                    'Email' => $member->email,
                    'Phone' => $member->phone,
                    'Location' => trim(implode(', ', array_filter([$member->city, $member->state]))),
                    'Member since' => $member->member_since?->format('M j, Y'),
                    'Dues paid through' => $member->dues_paid_through?->format('M j, Y'),
                ] as $label => $value)
                    <div>
                        <dt class="text-ink-400">{{ $label }}</dt>
                        <dd class="font-medium text-ink-800 {{ $label === 'Dues paid through' && $member->duesCurrent() === false ? 'text-red-600' : '' }}">
                            @if ($label === 'Email' && $value) <a href="mailto:{{ $value }}" class="text-signal-600">{{ $value }}</a> @else {{ $value ?: '—' }} @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
            @if ($member->notes)
                <p class="mt-5 whitespace-pre-line border-t border-ink-100 pt-4 text-sm text-ink-600">{{ $member->notes }}</p>
            @endif
        </aside>
    </div>
</x-layouts.app>
