<x-layouts.app title="Net Attendance">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Net Attendance</h1>
            <p class="mt-1 text-sm text-ink-500">Every net, its details and who checked in.</p>
        </div>
        @can('run-nets', $currentClub)
            <a href="{{ route('nets.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Start a net</a>
        @endcan
    </div>

    <form method="GET" class="mb-6 max-w-md">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-300" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Search nets, sponsors or a callsign…" class="input pl-9">
        </div>
    </form>

    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-ink-100">
            <thead class="bg-ink-50/50">
                <tr>
                    <th class="th">Date</th>
                    <th class="th">Net</th>
                    <th class="th hidden md:table-cell">Sponsor</th>
                    <th class="th hidden sm:table-cell">Frequency / mode</th>
                    <th class="th hidden lg:table-cell">Net control</th>
                    <th class="th text-right">Check-ins</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($nets as $net)
                    <tr class="cursor-pointer hover:bg-ink-50" onclick="window.location='{{ route('nets.show', $net) }}'">
                        <td class="td whitespace-nowrap font-medium text-ink-900">{{ $net->net_date->format('D, M j, Y') }}</td>
                        <td class="td">
                            <a href="{{ route('nets.show', $net) }}" class="font-medium text-ink-900 hover:text-signal-600">{{ $net->name }}</a>
                            @if ($net->isOpen())
                                <span class="badge ml-2 bg-emerald-100 text-emerald-700">Open</span>
                            @endif
                        </td>
                        <td class="td hidden md:table-cell">{{ $net->sponsor }}</td>
                        <td class="td hidden whitespace-nowrap sm:table-cell">{{ $net->frequencyLabel() }} <span class="badge bg-ink-100 text-ink-600">{{ $net->mode }}</span></td>
                        <td class="td hidden font-mono lg:table-cell">{{ $net->net_control_callsign ?? '—' }}</td>
                        <td class="td text-right text-base font-semibold tabular-nums text-ink-900">{{ $net->check_ins_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-16 text-center text-ink-500">{{ $search ? 'Nothing matches that search.' : 'No nets yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $nets->links() }}</div>
</x-layouts.app>
