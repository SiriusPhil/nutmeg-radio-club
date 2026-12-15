<x-layouts.app title="My clubs">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-signal-600">{{ now()->format('l, F j') }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
            <p class="mt-1 text-ink-500">{{ config('platform.name') }} · {{ config('platform.tagline') }}</p>
        </div>
        @can('platform-admin')
            <a href="{{ route('admin.clubs.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add a club</a>
        @endcan
    </div>

    @foreach ($openNets as $open)
        <a href="{{ route('nets.show', ['club' => $open->club, 'net' => $open]) }}" class="mb-4 flex items-center gap-4 rounded-2xl bg-gradient-to-r from-ink-900 to-ink-800 p-5 text-white shadow-lg transition hover:shadow-xl">
            <span class="relative flex size-3"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-3 rounded-full bg-emerald-400"></span></span>
            <div class="flex-1">
                <div class="font-semibold">{{ $open->club->short_name }} · {{ $open->name }} is open</div>
                <div class="text-sm text-ink-300">{{ $open->net_date->format('D M j') }} · {{ $open->frequencyLabel() }} {{ $open->mode }} · {{ $open->check_ins_count }} check-ins</div>
            </div>
            <span class="text-sm font-semibold text-amber-300">Continue logging →</span>
        </a>
    @endforeach

    <h2 class="mb-4 mt-8 text-sm font-semibold uppercase tracking-wide text-ink-400">{{ auth()->user()->isSuperAdmin() ? 'Clubs on the platform' : 'Your clubs' }}</h2>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($clubs as $c)
            <a href="{{ route('club.dashboard', $c) }}" class="card group p-6 transition hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-start gap-4">
                    <div class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-950 text-xs font-bold text-white">{{ \Illuminate\Support\Str::limit($c->short_name, 5, '') }}</div>
                    <div class="min-w-0">
                        <div class="font-semibold text-ink-900 group-hover:text-signal-600">{{ $c->name }}</div>
                        <div class="text-sm text-ink-500">{{ collect([$c->callsign, $c->city])->filter()->implode(' · ') ?: $c->short_name }}</div>
                    </div>
                </div>
                <div class="mt-5 flex gap-6 text-sm">
                    <div><span class="text-lg font-bold tabular-nums">{{ $c->members_count }}</span> <span class="text-ink-500">members</span></div>
                    <div><span class="text-lg font-bold tabular-nums">{{ $c->nets_count }}</span> <span class="text-ink-500">nets this year</span></div>
                </div>
                @if ($role = auth()->user()->roleIn($c))
                    <div class="mt-4"><span class="badge bg-ink-100 text-ink-600">{{ auth()->user()->isSuperAdmin() ? 'Platform admin' : $role->label() }}</span></div>
                @endif
            </a>
        @empty
            <div class="card col-span-full p-12 text-center text-ink-500">
                You haven't been added to a club yet. Ask your club's admin to give you access.
            </div>
        @endforelse
    </div>

    <section class="mt-12 rounded-2xl bg-ink-950 p-8 text-white">
        <div class="flex flex-wrap items-center gap-8">
            <x-logo size="md" class="w-48" />
            <div class="max-w-xl flex-1">
                <h2 class="text-xl font-bold">Coming to {{ config('platform.name') }}</h2>
                <p class="mt-2 text-ink-300">Member profiles and an expertise directory, special interest groups, a statewide events calendar and net directory, an Elmer network, speakers bureau, equipment sharing and more. Clubs keep their independence; the platform connects them.</p>
            </div>
        </div>
    </section>
</x-layouts.app>
