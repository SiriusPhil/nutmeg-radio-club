<x-layouts.app :title="$post->title">
    @php([$stateLabel, $stateClass] = $post->stateBadge())
    <article class="mx-auto max-w-3xl">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('posts.index') }}" class="text-sm font-medium text-ink-500 hover:text-ink-700">← All posts</a>
            @if ($post->canBeManagedBy(auth()->user()))
                <a href="{{ route('posts.edit', $post) }}" class="btn-ghost py-1.5"><x-icon name="pencil" class="size-4" /> Edit</a>
            @endif
        </div>

        @if ($post->state() !== 'published')
            <div class="mt-4 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-800 ring-1 ring-sky-200">
                <span class="badge {{ $stateClass }}">{{ $stateLabel }}</span>
                Only people who can edit this post can see it right now.
            </div>
        @endif

        <header class="mt-6">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                @if ($post->category)
                    <a href="{{ route('posts.index', ['category' => $post->category->slug]) }}" class="badge {{ $post->category->badgeClass() }}">{{ $post->category->name }}</a>
                @endif
                <a href="{{ route('posts.index', ['club' => $post->club?->slug ?? 'statewide']) }}" class="font-medium text-ink-500 hover:text-ink-700">{{ $post->club?->name ?? config('platform.name') }}</a>
            </div>
            <h1 class="mt-3 text-4xl font-extrabold leading-tight tracking-tight text-ink-950 sm:text-5xl">{{ $post->title }}</h1>
            @if ($post->excerpt)
                <p class="mt-4 text-xl leading-relaxed text-ink-500">{{ $post->excerpt }}</p>
            @endif
            <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-y border-ink-100 py-4 text-sm text-ink-500">
                <div class="flex items-center gap-3">
                    <div class="grid size-10 place-items-center rounded-full bg-ink-900 text-sm font-semibold text-white">{{ $post->author?->initials() ?? '?' }}</div>
                    <div>
                        <div class="font-semibold text-ink-900">{{ $post->author?->name ?? 'Former member' }}</div>
                        @if ($post->author?->callsign)<div class="font-mono text-xs">{{ $post->author->callsign }}</div>@endif
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5"><x-icon name="calendar" class="size-4" /> {{ ($post->published_at ?? $post->updated_at)->format('F j, Y') }}</span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="clock" class="size-4" /> {{ $post->reading_minutes }} min read</span>
                <span class="inline-flex items-center gap-1.5"><x-icon name="eye" class="size-4" /> {{ number_format($post->views) }}</span>
                @if ($post->visibility === 'club')
                    <span class="badge bg-amber-100 text-amber-800"><x-icon name="lock" class="size-3" /> {{ $post->club?->short_name }} members only</span>
                @endif
            </div>
        </header>

        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="" class="mt-8 w-full rounded-2xl object-cover shadow-lg">
        @endif

        <div class="prose prose-lg prose-ink mt-8 max-w-none">{!! $post->body !!}</div>

        @if ($post->tags->isNotEmpty())
            <div class="mt-10 flex flex-wrap gap-2">
                @foreach ($post->tags as $tag)
                    <a href="{{ route('posts.index', ['tag' => $tag->slug]) }}" class="badge bg-white py-1 text-ink-600 ring-1 ring-ink-200 hover:ring-ink-300">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="mt-8 flex items-center gap-3 border-t border-ink-100 pt-6" x-data="{ copied: false }">
            <button type="button" class="btn-ghost py-1.5" @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)">
                <x-icon name="link" class="size-4" /> <span x-text="copied ? 'Link copied' : 'Copy link'"></span>
            </button>
            @if ($post->expires_at)
                <span class="text-xs text-ink-400">{{ $post->expires_at->isFuture() ? 'Shows until' : 'Expired' }} {{ $post->expires_at->format('M j, Y g:i a') }}</span>
            @endif
        </div>

        {{-- Comments --}}
        <section id="comments" class="mt-12">
            <h2 class="text-xl font-bold">Comments <span class="text-ink-400">{{ $comments->sum(fn ($c) => 1 + $c->replies->count()) ?: '' }}</span></h2>

            <div class="mt-6 space-y-6">
                @foreach ($comments as $comment)
                    <div x-data="{ replying: false }">
                        @include('posts._comment', ['comment' => $comment])
                        <div class="ml-12 mt-4 space-y-4 border-l-2 border-ink-100 pl-5">
                            @foreach ($comment->replies as $reply)
                                @include('posts._comment', ['comment' => $reply])
                            @endforeach
                            @if ($post->allow_comments && $post->isLive())
                                <button type="button" x-show="!replying" @click="replying = true; $nextTick(() => $refs.reply.focus())" class="text-xs font-semibold text-ink-500 hover:text-signal-600">Reply</button>
                                <form x-cloak x-show="replying" method="POST" action="{{ route('comments.store', $post) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                    <textarea x-ref="reply" name="body" rows="2" class="input" placeholder="Write a reply…" required></textarea>
                                    <div class="flex gap-2"><button class="btn-dark py-1.5 text-xs">Reply</button><button type="button" class="btn-ghost py-1.5 text-xs" @click="replying = false">Cancel</button></div>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($post->allow_comments && $post->isLive())
                <form method="POST" action="{{ route('comments.store', $post) }}" class="card mt-8 p-5">
                    @csrf
                    <label for="body" class="label">Add a comment</label>
                    <textarea id="body" name="body" rows="3" class="input" placeholder="Share your thoughts, 73…" required>{{ old('body') }}</textarea>
                    @error('body')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    <div class="mt-3 flex justify-end"><button class="btn-primary">Post comment</button></div>
                </form>
            @elseif (! $post->allow_comments)
                <p class="mt-6 text-sm text-ink-400">Comments are off for this post.</p>
            @endif
        </section>
    </article>

    @if ($related->isNotEmpty())
        <section class="mx-auto mt-16 max-w-5xl">
            <h2 class="mb-5 text-sm font-semibold uppercase tracking-wider text-ink-400">More posts</h2>
            <div class="grid gap-6 sm:grid-cols-3">
                @foreach ($related as $p)
                    @include('posts._card', ['post' => $p])
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
