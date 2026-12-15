<x-widget :title="$title" icon="link">
    <ul class="space-y-1">
        @forelse ($links as $link)
            <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="-mx-2 flex items-center justify-between rounded-lg px-2 py-1.5 text-sm font-medium text-ink-700 hover:bg-ink-50 hover:text-signal-600">{{ $link['label'] }} <span class="text-ink-300">↗</span></a></li>
        @empty
            <li class="text-sm text-ink-400">Add links in this widget's settings.</li>
        @endforelse
    </ul>
</x-widget>
