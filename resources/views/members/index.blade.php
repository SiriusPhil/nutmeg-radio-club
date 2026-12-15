<x-layouts.app title="Members">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Members</h1>
            <p class="mt-1 text-sm text-ink-500">The club roster. Net check-ins are credited to members by callsign.</p>
        </div>
        @can('manage-members', $currentClub)
            <a href="{{ route('members.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add member</a>
        @endcan
    </div>

    <div class="mb-6 flex flex-wrap items-center gap-4">
        <form method="GET" class="w-full max-w-sm">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-300" />
                <input type="search" name="q" value="{{ $search }}" placeholder="Search callsign, name or email…" class="input pl-9">
            </div>
        </form>
        <div class="flex rounded-lg bg-white p-1 text-sm ring-1 ring-ink-200">
            @foreach (['active' => 'Active', 'lapsed' => 'Lapsed', 'all' => 'All'] as $key => $label)
                <a href="{{ route('members.index', ['status' => $key, 'q' => $search ?: null]) }}"
                   class="rounded-md px-3 py-1.5 font-medium {{ $status === $key ? 'bg-ink-900 text-white' : 'text-ink-600 hover:text-ink-900' }}">
                    {{ $label }}
                    <span class="ml-1 text-xs opacity-60">{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-ink-100">
            <thead class="bg-ink-50/50">
                <tr>
                    <th class="th">Callsign</th>
                    <th class="th">Name</th>
                    <th class="th hidden md:table-cell">Membership</th>
                    <th class="th hidden lg:table-cell">Dues through</th>
                    <th class="th text-right">Check-ins <span class="normal-case tracking-normal">(12 mo / all)</span></th>
                    <th class="th hidden sm:table-cell text-right">Last net</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($members as $m)
                    @php($a = $activity[$m->callsign] ?? ['total' => 0, 'year' => 0, 'last' => null])
                    <tr class="cursor-pointer hover:bg-ink-50" onclick="window.location='{{ route('members.show', $m) }}'">
                        <td class="td"><a href="{{ route('members.show', $m) }}" class="font-mono text-base font-bold text-ink-900 hover:text-signal-600">{{ $m->callsign }}</a></td>
                        <td class="td font-medium text-ink-900">{{ $m->fullName() }}</td>
                        <td class="td hidden md:table-cell">
                            <span class="badge bg-ink-100 text-ink-600">{{ $m->membership_type }}</span>
                            @if (! $m->isActive()) <span class="badge bg-red-100 text-red-700">Lapsed</span> @endif
                            @if ($m->arrl_member) <span class="badge bg-sky-100 text-sky-700">ARRL</span> @endif
                        </td>
                        <td class="td hidden lg:table-cell">
                            @if ($m->dues_paid_through)
                                <span class="{{ $m->duesCurrent() ? 'text-emerald-700' : 'text-red-600' }}">{{ $m->dues_paid_through->format('M j, Y') }}</span>
                            @else
                                <span class="text-ink-300">—</span>
                            @endif
                        </td>
                        <td class="td text-right tabular-nums"><span class="text-base font-semibold text-ink-900">{{ $a['year'] }}</span> <span class="text-ink-400">/ {{ $a['total'] }}</span></td>
                        <td class="td hidden text-right sm:table-cell">{{ $a['last'] ? \Illuminate\Support\Carbon::parse($a['last'])->format('M j, Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-16 text-center text-ink-500">
                        {{ $search ? 'No members match that search.' : 'No members yet. Add them here, or click "+ Member" next to a check-in during a net.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $members->links() }}</div>
</x-layouts.app>
