<x-layouts.app title="Subscribe to the calendar">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('events.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← Calendar</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">Put the calendar on your phone</h1>
        <p class="mt-2 text-ink-500">Subscribe once and every event you can see here shows up in Apple Calendar, Google Calendar or Outlook, and stays up to date by itself.</p>

        <div class="card mt-6 space-y-6 p-6" x-data="{ copied: false }">
            <div>
                <label class="label">Your private calendar address</label>
                <div class="flex gap-2">
                    <input readonly value="{{ $url }}" class="input font-mono text-xs" @focus="$el.select()">
                    <button type="button" class="btn-dark shrink-0" @click="navigator.clipboard.writeText(@js($url)); copied = true; setTimeout(() => copied = false, 2000)" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                </div>
                <p class="mt-1 text-xs text-ink-400">Keep it to yourself: anyone with this address can see your calendar.</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <a href="{{ $webcal }}" class="btn-primary">Open in Apple Calendar or Outlook</a>
                <a href="https://calendar.google.com/calendar/r?cid={{ urlencode($webcal) }}" target="_blank" rel="noopener" class="btn-ghost">Add to Google Calendar ↗</a>
            </div>

            <div class="space-y-2 border-t border-ink-100 pt-5 text-sm text-ink-600">
                <p><span class="font-semibold text-ink-900">iPhone:</span> Settings → Calendar → Accounts → Add Account → Other → Add Subscribed Calendar, then paste the address.</p>
                <p><span class="font-semibold text-ink-900">Google:</span> on a computer, Other calendars → + → From URL, then paste the address.</p>
            </div>

            <form method="POST" action="{{ route('calendar.subscribe.reset') }}" class="border-t border-ink-100 pt-5 text-sm" onsubmit="return confirm('Make a new address? Calendars using the old one will stop updating.')">
                @csrf
                <button class="font-medium text-ink-500 hover:text-red-600">Shared it by mistake? Make a new address</button>
            </form>
        </div>
    </div>
</x-layouts.app>
