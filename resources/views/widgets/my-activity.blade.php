<x-widget :title="$title" icon="activity">
    @if (! $call)
        <p class="text-sm text-ink-500">Add your callsign to your account to see your check-ins here.</p>
    @else
        <div class="font-mono text-sm font-bold text-ink-500">{{ $call }}</div>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-ink-50 p-3"><div class="text-2xl font-bold tabular-nums">{{ $thisYear }}</div><div class="text-xs text-ink-500">check-ins this year</div></div>
            <div class="rounded-xl bg-ink-50 p-3"><div class="text-2xl font-bold tabular-nums">{{ $total }}</div><div class="text-xs text-ink-500">all time</div></div>
        </div>
        @if ($last)
            <p class="mt-3 text-xs text-ink-500">Last: {{ $last->net->name }} ({{ $last->net->club->short_name }}), {{ $last->net->net_date->format('M j') }}</p>
        @endif
    @endif
</x-widget>
