@if ($post)
    <a href="{{ route('posts.show', $post) }}" class="group relative block h-full min-h-[16rem] overflow-hidden rounded-2xl bg-ink-950 shadow-lg">
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="" class="absolute inset-0 size-full object-cover opacity-60 transition duration-700 group-hover:scale-105">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/50 to-transparent"></div>
        <div class="relative flex h-full flex-col justify-end p-6 sm:p-8">
            <div class="flex items-center gap-2 text-xs">
                <span class="badge bg-signal-500 text-white">Featured</span>
                <span class="font-medium text-ink-300">{{ $post->scopeLabel() }}</span>
            </div>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-white">{{ $post->title }}</h2>
            <p class="mt-2 line-clamp-2 text-ink-200">{{ $post->summary(200) }}</p>
            <div class="mt-3 text-xs text-ink-300">{{ $post->author?->callsign ?? $post->author?->name }} · {{ $post->published_at->format('M j') }} · {{ $post->reading_minutes }} min read</div>
        </div>
    </a>
@else
    <x-widget :title="$title" icon="star">
        <p class="py-6 text-center text-sm text-ink-400">Nothing featured right now. Tick "Feature it" on a post to put it here.</p>
    </x-widget>
@endif
