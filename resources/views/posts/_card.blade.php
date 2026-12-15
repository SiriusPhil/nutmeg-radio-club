<article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
    <a href="{{ route('posts.show', $post) }}" class="relative block aspect-[16/9] overflow-hidden bg-gradient-to-br from-ink-900 to-ink-700">
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <div class="grid size-full place-items-center"><x-icon name="news" class="size-10 text-white/20" /></div>
        @endif
        @if ($post->is_pinned)
            <span class="badge absolute left-3 top-3 bg-white/90 text-ink-800 shadow"><x-icon name="pin" class="size-3" /> Pinned</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($post->category)
                <a href="{{ route('posts.index', ['category' => $post->category->slug]) }}" class="badge {{ $post->category->badgeClass() }}">{{ $post->category->name }}</a>
            @endif
            <span class="font-medium text-ink-400">{{ $post->scopeLabel() }}</span>
            @if ($post->state() !== 'published')
                @php([$label, $class] = $post->stateBadge())
                <span class="badge {{ $class }}">{{ $label }}</span>
            @endif
        </div>
        <h3 class="mt-2 text-lg font-bold leading-snug tracking-tight text-ink-950 group-hover:text-signal-600">
            <a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
        </h3>
        <p class="mt-2 line-clamp-3 flex-1 text-sm text-ink-500">{{ $post->summary(180) }}</p>
        <div class="mt-4 flex items-center gap-3 text-xs text-ink-400">
            <span class="font-medium text-ink-600">{{ $post->author?->callsign ?? $post->author?->name }}</span>
            <span>{{ ($post->published_at ?? $post->updated_at)->format('M j, Y') }}</span>
            <span>{{ $post->reading_minutes }} min read</span>
            @if (($post->comments_count ?? 0) > 0)
                <span class="ml-auto inline-flex items-center gap-1"><x-icon name="message" class="size-3.5" /> {{ $post->comments_count }}</span>
            @endif
        </div>
    </div>
</article>
