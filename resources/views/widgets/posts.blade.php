<x-widget :title="$title" icon="news" :href="route('posts.index')">
    @forelse ($posts as $post)
        <a href="{{ route('posts.show', $post) }}" class="group -mx-2 flex gap-4 rounded-xl p-2 hover:bg-ink-50">
            @if ($options['images'])
                <div class="aspect-[4/3] w-24 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-ink-800 to-ink-600">
                    @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" class="size-full object-cover" loading="lazy">@endif
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 text-xs">
                    @if ($post->is_pinned)<x-icon name="pin" class="size-3 text-signal-500" />@endif
                    @if ($post->category)<span class="badge {{ $post->category->badgeClass() }}">{{ $post->category->name }}</span>@endif
                    <span class="text-ink-400">{{ $post->scopeLabel() }} · {{ $post->published_at->diffForHumans() }}</span>
                </div>
                <div class="mt-1 truncate font-semibold text-ink-900 group-hover:text-signal-600">{{ $post->title }}</div>
                <p class="line-clamp-2 text-sm text-ink-500">{{ $post->summary(160) }}</p>
            </div>
        </a>
    @empty
        <p class="py-6 text-center text-sm text-ink-400">No posts yet.@can('publish') <a href="{{ route('posts.create') }}" class="font-semibold text-signal-600">Write the first one</a>.@endcan</p>
    @endforelse
</x-widget>
