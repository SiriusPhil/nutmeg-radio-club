@props(['title', 'icon' => null, 'href' => null, 'action' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'card flex h-full flex-col overflow-hidden']) }}>
    <header class="flex items-center gap-2 px-5 pt-4 pb-3">
        @if ($icon)<x-icon :name="$icon" class="size-4 text-signal-500" />@endif
        <h2 class="flex-1 truncate text-sm font-semibold text-ink-900">{{ $title }}</h2>
        @if ($href)
            <a href="{{ $href }}" class="text-xs font-semibold text-ink-400 hover:text-signal-600">{{ $action ?? 'See all' }} →</a>
        @endif
    </header>
    <div class="{{ $flush ? '' : 'px-5 pb-5' }} flex-1">{{ $slot }}</div>
</section>
