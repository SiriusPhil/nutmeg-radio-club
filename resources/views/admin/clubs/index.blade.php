<x-layouts.app title="All clubs">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">All clubs</h1>
            <p class="mt-1 text-sm text-ink-500">Clubs using {{ config('platform.name') }}. Each keeps its own nets, roster and team.</p>
        </div>
        <a href="{{ route('admin.clubs.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add a club</a>
    </div>
    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-ink-100">
            <thead class="bg-ink-50/50"><tr>
                <th class="th">Club</th><th class="th hidden md:table-cell">Web address</th>
                <th class="th text-right">Team</th><th class="th text-right">Members</th><th class="th text-right">Nets</th><th class="th"></th>
            </tr></thead>
            <tbody class="divide-y divide-ink-100">
                @foreach ($clubs as $c)
                    <tr class="{{ $c->is_active ? '' : 'opacity-50' }}">
                        <td class="td">
                            <a href="{{ route('club.dashboard', $c) }}" class="font-medium text-ink-900 hover:text-signal-600">{{ $c->name }}</a>
                            <div class="text-xs text-ink-400">{{ $c->short_name }}@if($c->callsign) · {{ $c->callsign }}@endif</div>
                        </td>
                        <td class="td hidden font-mono text-xs md:table-cell">/clubs/{{ $c->slug }}</td>
                        <td class="td text-right tabular-nums">{{ $c->users_count }}</td>
                        <td class="td text-right tabular-nums">{{ $c->members_count }}</td>
                        <td class="td text-right tabular-nums">{{ $c->nets_count }}</td>
                        <td class="td whitespace-nowrap text-right">
                            <a href="{{ route('club.settings.edit', $c) }}" class="font-medium text-signal-600 hover:text-signal-700">Settings</a>
                            <form method="POST" action="{{ route('admin.clubs.toggle', $c) }}" class="ml-4 inline">
                                @csrf
                                <button class="text-sm text-ink-500 hover:text-ink-800">{{ $c->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
