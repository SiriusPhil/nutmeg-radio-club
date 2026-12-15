<section class="relative h-full overflow-hidden rounded-2xl bg-gradient-to-br from-ink-950 via-ink-900 to-ink-800 p-6 text-white shadow-lg sm:p-8">
    <img src="{{ asset('images/nutmeg-logo-360.png') }}" alt="" class="pointer-events-none absolute -right-6 -top-6 hidden w-64 opacity-10 sm:block">
    <p class="text-sm font-medium text-signal-300">{{ now()->format('l, F j') }}</p>
    <h1 class="mt-1 text-3xl font-bold tracking-tight">{{ $greeting }}, {{ $firstName }}</h1>
    <p class="mt-1 text-ink-300">{{ config('platform.name') }} · {{ config('platform.tagline') }}</p>
    <div class="mt-6 flex flex-wrap gap-2">
        @if ($canPublish)
            <a href="{{ route('posts.create') }}" class="btn bg-white/10 text-white ring-1 ring-white/15 hover:bg-white/20"><x-icon name="pencil" class="size-4" /> Write a post</a>
            <a href="{{ route('events.create') }}" class="btn bg-white/10 text-white ring-1 ring-white/15 hover:bg-white/20"><x-icon name="calendar" class="size-4" /> Add an event</a>
        @endif
        @if ($netClub)
            <a href="{{ route('nets.create', ['club' => $netClub]) }}" class="btn bg-signal-500 text-white hover:bg-signal-600"><x-icon name="radio" class="size-4" /> Start a net</a>
        @endif
        <a href="{{ route('events.index') }}" class="btn bg-white/10 text-white ring-1 ring-white/15 hover:bg-white/20">Calendar</a>
    </div>
</section>
