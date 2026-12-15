<x-layouts.app title="Posts">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ $drafts ? 'Drafts & scheduled' : 'Posts' }}</h1>
            <p class="mt-1 text-ink-500">{{ $drafts ? 'Posts that aren\'t showing yet, and ones that have expired.' : 'News and stories from your clubs and around the state.' }}</p>
        </div>
        <div class="flex items-center gap-2">
            @can('publish')
                @if ($drafts)
                    <a href="{{ route('posts.index') }}" class="btn-ghost">All posts</a>
                @elseif ($draftCount)
                    <a href="{{ route('posts.index', ['view' => 'drafts']) }}" class="btn-ghost">Drafts & scheduled <span class="badge bg-ink-100 text-ink-600">{{ $draftCount }}</span></a>
                @endif
                <a href="{{ route('posts.create') }}" class="btn-primary"><x-icon name="pencil" class="size-4" /> Write a post</a>
            @endcan
        </div>
    </div>

    @if ($hero)
        <a href="{{ route('posts.show', $hero) }}" class="group relative mb-10 block overflow-hidden rounded-3xl bg-ink-950 shadow-xl">
            @if ($hero->coverUrl())
                <img src="{{ $hero->coverUrl() }}" alt="" class="absolute inset-0 size-full object-cover opacity-60 transition duration-700 group-hover:scale-105">
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/60 to-transparent"></div>
            <div class="relative flex min-h-[20rem] flex-col justify-end p-8 sm:p-12">
                <div class="flex items-center gap-2 text-xs">
                    <span class="badge bg-signal-500 text-white">{{ $hero->is_pinned ? 'Pinned' : 'Featured' }}</span>
                    @if ($hero->category) <span class="badge bg-white/15 text-white">{{ $hero->category->name }}</span> @endif
                    <span class="font-medium text-ink-300">{{ $hero->scopeLabel() }}</span>
                </div>
                <h2 class="mt-3 max-w-3xl text-3xl font-bold tracking-tight text-white sm:text-4xl">{{ $hero->title }}</h2>
                <p class="mt-3 max-w-2xl text-ink-200">{{ $hero->summary(240) }}</p>
                <div class="mt-5 text-sm text-ink-300">{{ $hero->author?->callsign ?? $hero->author?->name }} · {{ $hero->published_at->format('F j, Y') }} · {{ $hero->reading_minutes }} min read</div>
            </div>
        </a>
    @endif

    <div class="grid gap-8 lg:grid-cols-[1fr_16rem]">
        <div>
            @if (array_filter($filters))
                <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-ink-500">Showing</span>
                    @foreach ($filters as $key => $value)
                        @if ($value)
                            <a href="{{ route('posts.index', array_filter(array_merge($filters, [$key => null, 'view' => $drafts ? 'drafts' : null]))) }}" class="badge bg-ink-900 py-1 text-white">{{ $key === 'q' ? '“'.$value.'”' : $value }} <x-icon name="x" class="size-3" /></a>
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($posts->isEmpty())
                <div class="card p-14 text-center">
                    <x-icon name="news" class="mx-auto size-10 text-ink-200" />
                    <p class="mt-3 font-medium text-ink-700">{{ $drafts ? 'Nothing waiting.' : 'No posts yet.' }}</p>
                    @can('publish')
                        @unless ($drafts)<p class="mt-1 text-sm text-ink-500">Be the first: <a href="{{ route('posts.create') }}" class="font-semibold text-signal-600">write a post</a>.</p>@endunless
                    @endcan
                </div>
            @else
                <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($posts as $post)
                        @continue($hero && $hero->is($post))
                        @include('posts._card', ['post' => $post])
                    @endforeach
                </div>
                <div class="mt-8">{{ $posts->links() }}</div>
            @endif
        </div>

        <aside class="space-y-8">
            <form method="GET" action="{{ route('posts.index') }}">
                @if ($drafts)<input type="hidden" name="view" value="drafts">@endif
                <label class="relative block">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-2.5 size-4 text-ink-300" />
                    <input name="q" value="{{ $filters['q'] }}" class="input pl-9" placeholder="Search posts">
                </label>
            </form>

            @if ($categories->isNotEmpty())
                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Categories</h3>
                    <ul class="space-y-0.5">
                        @foreach ($categories as $c)
                            <li><a href="{{ route('posts.index', ['category' => $c->slug]) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm hover:bg-white {{ $filters['category'] === $c->slug ? 'bg-white font-semibold text-signal-700 shadow-sm' : 'text-ink-700' }}">{{ $c->name }} <span class="text-xs text-ink-400">{{ $c->posts_count }}</span></a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($clubs->count() > 0)
                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">From</h3>
                    <ul class="space-y-0.5">
                        <li><a href="{{ route('posts.index', ['club' => 'statewide']) }}" class="block rounded-lg px-2 py-1.5 text-sm hover:bg-white {{ $filters['club'] === 'statewide' ? 'bg-white font-semibold text-signal-700 shadow-sm' : 'text-ink-700' }}">{{ config('platform.short_name') }} (statewide)</a></li>
                        @foreach ($clubs as $c)
                            <li><a href="{{ route('posts.index', ['club' => $c->slug]) }}" class="block rounded-lg px-2 py-1.5 text-sm hover:bg-white {{ $filters['club'] === $c->slug ? 'bg-white font-semibold text-signal-700 shadow-sm' : 'text-ink-700' }}">{{ $c->short_name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($tags->isNotEmpty())
                <div>
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-ink-400">Tags</h3>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($tags as $t)
                            <a href="{{ route('posts.index', ['tag' => $t->slug]) }}" class="badge {{ $filters['tag'] === $t->slug ? 'bg-ink-900 text-white' : 'bg-white text-ink-600 ring-1 ring-ink-200 hover:ring-ink-300' }}">#{{ $t->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>
    </div>
</x-layouts.app>
