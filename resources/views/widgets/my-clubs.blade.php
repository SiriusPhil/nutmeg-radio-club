<x-widget :title="$title" icon="users">
    <div class="grid gap-3 sm:grid-cols-2">
        @forelse ($clubs as $c)
            <a href="{{ route('club.dashboard', $c) }}" class="group rounded-xl p-4 ring-1 ring-ink-100 transition hover:bg-ink-50 hover:ring-ink-200">
                <div class="flex items-center gap-3">
                    <div class="grid size-10 shrink-0 place-items-center rounded-lg bg-ink-950 text-[10px] font-bold text-white">{{ \Illuminate\Support\Str::limit($c->short_name, 5, '') }}</div>
                    <div class="min-w-0">
                        <div class="truncate font-semibold text-ink-900 group-hover:text-signal-600">{{ $c->name }}</div>
                        <div class="truncate text-xs text-ink-500">{{ collect([$c->callsign, $c->city])->filter()->implode(' · ') }}</div>
                    </div>
                </div>
                <div class="mt-3 flex gap-5 text-xs text-ink-500">
                    <span><b class="text-base text-ink-900 tabular-nums">{{ $c->members_count }}</b> members</span>
                    <span><b class="text-base text-ink-900 tabular-nums">{{ $c->nets_count }}</b> nets this year</span>
                </div>
            </a>
        @empty
            <p class="text-sm text-ink-500">You haven't been added to a club yet. Ask your club's admin to give you access.</p>
        @endforelse
    </div>
</x-widget>
