<x-widget :title="$title" icon="calendar" :href="route('events.index')" action="Calendar">
    <ul class="space-y-3">
        @forelse ($events as $e)
            <li>
                <a href="{{ route('events.show', $e) }}" class="group flex gap-3">
                    <div class="w-11 shrink-0 overflow-hidden rounded-lg text-center ring-1 ring-ink-100">
                        <div class="py-0.5 text-[10px] font-bold uppercase text-white" style="background: {{ $e->color() }}">{{ $e->starts_at->format('M') }}</div>
                        <div class="py-1 text-lg font-bold leading-none text-ink-900">{{ $e->starts_at->format('j') }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-ink-900 group-hover:text-signal-600 {{ $e->is_cancelled ? 'line-through opacity-60' : '' }}">{{ $e->title }}</div>
                        <div class="truncate text-xs text-ink-500">{{ $e->starts_at->format('D') }} · {{ $e->all_day ? 'All day' : $e->starts_at->format('g:i a') }} · {{ $e->scopeLabel() }}</div>
                        @if ($e->location_name || $e->on_air)<div class="truncate text-xs text-ink-400">{{ $e->location_name ?? $e->on_air }}</div>@endif
                    </div>
                </a>
            </li>
        @empty
            <li class="py-6 text-center text-sm text-ink-400">Nothing on the calendar yet.</li>
        @endforelse
    </ul>
</x-widget>
