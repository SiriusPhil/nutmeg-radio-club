<x-layouts.app title="Club home">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-signal-600">{{ now()->format('l, F j') }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
            <p class="mt-1 text-ink-500">{{ $club->name }}@if($club->callsign) · <span class="font-mono">{{ $club->callsign }}</span>@endif</p>
        </div>
        @can('run-nets', $club)
            <a href="{{ route('nets.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Start a net</a>
        @endcan
    </div>

    @foreach ($openNets as $open)
        <a href="{{ route('nets.show', $open) }}" class="mb-6 flex items-center gap-4 rounded-2xl bg-gradient-to-r from-ink-900 to-ink-800 p-5 text-white shadow-lg transition hover:shadow-xl">
            <span class="relative flex size-3"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-3 rounded-full bg-emerald-400"></span></span>
            <div class="flex-1">
                <div class="font-semibold">{{ $open->name }} is open</div>
                <div class="text-sm text-ink-300">{{ $open->net_date->format('D M j') }} · {{ $open->frequencyLabel() }} {{ $open->mode }} · {{ $open->check_ins_count }} check-ins</div>
            </div>
            <span class="text-sm font-semibold text-amber-300">Continue logging →</span>
        </a>
    @endforeach

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Nets this year', $stats['nets_this_year'], 'calendar'],
            ['Check-ins this year', $stats['check_ins_this_year'], 'check-circle'],
            ['Active members', $stats['members'], 'user'],
            ['Avg. check-ins per net', $stats['average_check_ins'], 'activity'],
        ] as [$label, $value, $icon])
            <div class="card p-5">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-xs font-semibold uppercase tracking-wide">{{ $label }}</span>
                    <x-icon :name="$icon" class="size-4" />
                </div>
                <div class="mt-3 text-3xl font-bold tabular-nums tracking-tight">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-ink-100 px-6 py-4">
                <h2 class="font-semibold">Recent nets</h2>
                <a href="{{ route('nets.index') }}" class="text-sm font-medium text-signal-600 hover:text-signal-700">View all</a>
            </div>
            <ul class="divide-y divide-ink-100">
                @forelse ($recentNets as $net)
                    <li>
                        <a href="{{ route('nets.show', $net) }}" class="flex items-center gap-4 px-6 py-4 hover:bg-ink-50">
                            <div class="w-12 shrink-0 text-center">
                                <div class="text-[11px] font-semibold uppercase text-signal-600">{{ $net->net_date->format('M') }}</div>
                                <div class="text-xl font-bold leading-none">{{ $net->net_date->format('j') }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-medium">{{ $net->name }}</div>
                                <div class="truncate text-sm text-ink-500">{{ $net->frequencyLabel() }} · {{ $net->mode }} · NCS {{ $net->net_control_callsign ?? '—' }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-semibold tabular-nums">{{ $net->check_ins_count }}</div>
                                <div class="text-xs text-ink-400">check-ins</div>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-ink-500">
                        No nets logged yet.
                        @can('run-nets', $club) <a href="{{ route('nets.create') }}" class="font-medium text-signal-600">Start your first net</a>. @endcan
                    </li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="border-b border-ink-100 px-6 py-4">
                <h2 class="font-semibold">Regulars <span class="text-sm font-normal text-ink-400">· last 90 days</span></h2>
            </div>
            <ul class="divide-y divide-ink-100">
                @forelse ($regulars as $i => $r)
                    <li class="flex items-center gap-3 px-6 py-3">
                        <span class="w-5 text-sm font-semibold text-ink-300">{{ $i + 1 }}</span>
                        <div class="flex-1">
                            <span class="font-mono font-semibold">{{ $r->callsign }}</span>
                            @if (isset($memberCalls[$r->callsign])) <span class="badge bg-emerald-100 text-emerald-700">Member</span> @endif
                            <span class="text-sm text-ink-500">{{ $r->name }}</span>
                        </div>
                        <span class="badge bg-signal-50 text-signal-700">{{ $r->total }}</span>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-ink-500">Check-ins will show up here.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>
