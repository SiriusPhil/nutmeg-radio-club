<x-widget :title="$month->format('F Y')" icon="calendar" :href="route('events.index')" action="Open">
    <div class="grid grid-cols-7 text-center text-[10px] font-semibold uppercase tracking-wider text-ink-400">
        @foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $d)<div class="py-1">{{ $d }}</div>@endforeach
    </div>
    <div class="grid grid-cols-7 gap-y-1 text-center text-sm">
        @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
            @php($list = $byDay[$day->toDateString()] ?? [])
            <div class="relative mx-auto grid size-9 place-items-center rounded-full
                {{ $day->isToday() ? 'bg-signal-500 font-bold text-white' : ($day->month !== $month->month ? 'text-ink-300' : 'text-ink-700') }}"
                @if ($list) title="{{ collect($list)->map(fn ($e) => ($e->all_day ? '' : $e->starts_at->format('g:ia').' ').$e->title)->implode("\n") }}" @endif>
                {{ $day->day }}
                @if ($list)
                    <div class="absolute bottom-0.5 flex gap-0.5">
                        @foreach (array_slice($list, 0, 3) as $e)<span class="size-1 rounded-full" style="background: {{ $day->isToday() ? '#fff' : $e->color() }}"></span>@endforeach
                    </div>
                @endif
            </div>
        @endfor
    </div>
</x-widget>
