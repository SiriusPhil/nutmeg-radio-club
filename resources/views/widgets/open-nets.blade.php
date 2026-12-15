@if ($nets->isEmpty())
    <div x-show="editing" x-cloak>
        <x-widget :title="$title" icon="radio"><p class="text-sm text-ink-400">No nets are open. This widget only appears when one is.</p></x-widget>
    </div>
@else
    <div class="space-y-3">
        @foreach ($nets as $open)
            <a href="{{ route('nets.show', ['club' => $open->club, 'net' => $open]) }}" class="flex items-center gap-4 rounded-2xl bg-gradient-to-r from-ink-900 to-ink-800 p-5 text-white shadow-lg transition hover:shadow-xl">
                <span class="relative flex size-3"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-3 rounded-full bg-emerald-400"></span></span>
                <div class="flex-1">
                    <div class="font-semibold">{{ $open->club->short_name }} · {{ $open->name }} is open</div>
                    <div class="text-sm text-ink-300">{{ $open->net_date->format('D M j') }} · {{ $open->frequencyLabel() }} {{ $open->mode }} · {{ $open->check_ins_count }} check-ins</div>
                </div>
                <span class="text-sm font-semibold text-amber-300">Continue logging →</span>
            </a>
        @endforeach
    </div>
@endif
