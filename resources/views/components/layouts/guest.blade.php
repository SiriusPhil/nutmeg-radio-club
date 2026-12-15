@props(['title' => 'Sign in'])
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('platform.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full">
<div class="relative flex min-h-full overflow-hidden bg-ink-950">
    <svg class="pointer-events-none absolute -left-40 top-1/2 hidden h-[900px] w-[900px] -translate-y-1/2 text-signal-500/10 lg:block" viewBox="0 0 200 200" fill="none" stroke="currentColor">
        @foreach ([20, 40, 60, 80, 100] as $r)
            <circle cx="100" cy="100" r="{{ $r }}" stroke-width="0.6" />
        @endforeach
    </svg>

    <div class="relative hidden flex-1 flex-col items-center justify-center p-12 lg:flex">
        <x-logo size="xl" />
        <p class="mt-8 max-w-md text-center text-lg text-ink-300">Connecticut's radio community, connected every day. Tools for local clubs, shared expertise and statewide resources.</p>
        <p class="mt-10 text-sm text-ink-500">Members only. Sign-ins are logged.</p>
    </div>

    <div class="relative flex flex-1 items-center justify-center p-6 lg:max-w-xl lg:bg-ink-50">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex justify-center lg:hidden"><x-logo size="md" class="w-56" /></div>
            <div class="rounded-2xl bg-white p-8 shadow-xl ring-1 ring-ink-900/5 lg:shadow-none lg:ring-0 lg:bg-transparent lg:p-0">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
</body>
</html>
