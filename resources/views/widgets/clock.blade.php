<x-widget :title="$title" icon="clock">
    <div x-data="{ now: new Date(), t: null, init() { this.t = setInterval(() => this.now = new Date(), 1000) }, destroy() { clearInterval(this.t) } }" class="grid grid-cols-2 gap-3">
        <div class="rounded-xl bg-ink-50 p-3">
            <div class="text-xs font-semibold uppercase tracking-wider text-ink-400">Local</div>
            <div class="mt-1 font-mono text-2xl font-bold tabular-nums" x-text="now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })"></div>
            <div class="text-xs text-ink-500" x-text="now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })"></div>
        </div>
        <div class="rounded-xl bg-ink-950 p-3 text-white">
            <div class="text-xs font-semibold uppercase tracking-wider text-signal-300">UTC</div>
            <div class="mt-1 font-mono text-2xl font-bold tabular-nums" x-text="now.toISOString().substring(11, 19)"></div>
            <div class="text-xs text-ink-300" x-text="now.toLocaleDateString('en-US', { timeZone: 'UTC', weekday: 'short', month: 'short', day: 'numeric' })"></div>
        </div>
    </div>
</x-widget>
