<x-widget :title="$title" icon="pencil" class="!bg-amber-50 !ring-amber-200">
    @if (filled($options['text']))
        <div class="whitespace-pre-line text-sm text-ink-800">{{ $options['text'] }}</div>
    @else
        <p class="text-sm text-ink-400">Write a note in this widget's settings (Customize → <x-icon name="settings" class="inline size-3.5" />).</p>
    @endif
</x-widget>
