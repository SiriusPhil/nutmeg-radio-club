<x-layouts.app title="Security log">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight">Security log</h1>
        <p class="mt-1 text-sm text-ink-500">Sign-ins, failed attempts, lockouts, account and net changes.</p>
    </div>
    @php($tone = fn ($e) => match (true) {
        in_array($e, ['login_failed', 'lockout', '2fa_failed', '2fa_disabled', 'user_deleted', 'net_deleted']) => 'bg-red-100 text-red-700',
        in_array($e, ['login', '2fa_enabled']) => 'bg-emerald-100 text-emerald-700',
        default => 'bg-ink-100 text-ink-600',
    })
    <div class="card overflow-hidden">
        <table class="min-w-full divide-y divide-ink-100">
            <thead class="bg-ink-50/50">
                <tr><th class="th">When</th><th class="th">Event</th><th class="th">User</th><th class="th">Details</th><th class="th hidden md:table-cell">IP</th></tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="td whitespace-nowrap" title="{{ $log->created_at }}">{{ \Illuminate\Support\Carbon::parse($log->created_at)->diffForHumans() }}</td>
                        <td class="td"><span class="badge {{ $tone($log->event) }}">{{ str_replace('_', ' ', $log->event) }}</span></td>
                        <td class="td">{{ $log->user?->name ?? '—' }}</td>
                        <td class="td">{{ $log->description }}</td>
                        <td class="td hidden font-mono text-xs md:table-cell">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-ink-400">Nothing logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $logs->links() }}</div>
</x-layouts.app>
