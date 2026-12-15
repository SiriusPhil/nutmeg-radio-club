<x-widget :title="$title" icon="radio">
    <ul class="divide-y divide-ink-100">
        @forelse ($nets as $net)
            <li>
                <a href="{{ route('nets.show', ['club' => $net->club, 'net' => $net]) }}" class="group flex items-center gap-3 py-2">
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium text-ink-900 group-hover:text-signal-600">{{ $net->name }}</div>
                        <div class="text-xs text-ink-400">{{ $net->club->short_name }} · {{ $net->net_date->format('D M j') }} · {{ $net->frequencyLabel() }} {{ $net->mode }}</div>
                    </div>
                    <span class="text-lg font-bold tabular-nums text-ink-700">{{ $net->check_ins_count }}</span>
                </a>
            </li>
        @empty
            <li class="py-6 text-center text-sm text-ink-400">No nets yet.</li>
        @endforelse
    </ul>
</x-widget>
