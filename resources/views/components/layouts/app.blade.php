@props(['title' => null])
@php
    $user = auth()->user();
    $club = $currentClub ?? null;
    $myClubs = $user->accessibleClubs();
    $modules = $club ? collect(config('platform.club_modules')) : collect();
    $nav = fn ($pattern) => request()->routeIs($pattern)
        ? 'bg-white/10 text-white'
        : 'text-ink-300 hover:bg-white/5 hover:text-white';
    $role = $club ? $user->roleIn($club) : null;
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $club ? $club->short_name.' · ' : '' }}{{ config('platform.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full">
<div x-data="{ open: false }" class="min-h-full">
    {{-- Sidebar --}}
    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden" @click="open = false"></div>
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink-950 transition-transform lg:translate-x-0">
        <div class="relative px-5 pt-5 pb-3">
            <a href="{{ route('dashboard') }}" class="block"><x-logo size="md" class="mx-auto w-44" /></a>
            <button class="absolute right-3 top-3 text-ink-300 lg:hidden" @click="open = false"><x-icon name="x" /></button>
        </div>

        {{-- Club switcher --}}
        @if ($myClubs->isNotEmpty())
            <div class="px-4" x-data="{ pick: false }" @click.outside="pick = false">
                <button type="button" @click="pick = !pick"
                        class="flex w-full items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5 text-left ring-1 ring-white/10 hover:bg-white/10">
                    <div class="grid size-9 shrink-0 place-items-center rounded-lg bg-signal-600 text-[9px] font-bold tracking-tight text-white">{{ \Illuminate\Support\Str::limit($club?->short_name ?? '—', 5, '') }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[10px] font-semibold uppercase tracking-widest text-ink-400">Club</div>
                        <div class="truncate text-sm font-semibold text-white">{{ $club?->short_name ?? 'Choose a club' }}</div>
                    </div>
                    <svg class="size-4 text-ink-400" viewBox="0 0 20 20" fill="currentColor"><path d="M10 3a.75.75 0 0 1 .55.24l3.25 3.5a.75.75 0 1 1-1.1 1.02L10 4.852 7.3 7.76a.75.75 0 0 1-1.1-1.02l3.25-3.5A.75.75 0 0 1 10 3Zm-3.76 9.2a.75.75 0 0 1 1.06.04l2.7 2.908 2.7-2.908a.75.75 0 1 1 1.1 1.02l-3.25 3.5a.75.75 0 0 1-1.1 0l-3.25-3.5a.75.75 0 0 1 .04-1.06Z"/></svg>
                </button>
                <div x-cloak x-show="pick" x-transition class="absolute left-4 right-4 z-10 mt-2 overflow-hidden rounded-xl bg-white py-1 shadow-xl ring-1 ring-ink-900/10">
                    @foreach ($myClubs as $c)
                        <a href="{{ route('club.dashboard', $c) }}" class="flex items-center justify-between px-4 py-2 text-sm hover:bg-ink-50 {{ $club?->is($c) ? 'font-semibold text-signal-700' : 'text-ink-700' }}">
                            <span class="truncate">{{ $c->name }}</span>
                            @if ($club?->is($c)) <x-icon name="check" class="size-4" /> @endif
                        </a>
                    @endforeach
                    @can('platform-admin')
                        <a href="{{ route('admin.clubs.create') }}" class="flex items-center gap-2 border-t border-ink-100 px-4 py-2 text-sm text-ink-500 hover:bg-ink-50"><x-icon name="plus" class="size-4" /> Add a club</a>
                    @endcan
                </div>
            </div>
        @endif

        <nav class="flex-1 space-y-8 overflow-y-auto px-4 py-6">
            @if ($club)
                <div class="space-y-1">
                    <a href="{{ route('club.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('club.dashboard') }}">
                        <x-icon name="flag" /> Club home
                    </a>
                    @foreach ($modules as $module)
                        <a href="{{ route($module['route']) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav($module['active']) }}">
                            <x-icon :name="$module['icon']" /> {{ $module['label'] }}
                        </a>
                    @endforeach
                    @can('manage-club', $club)
                        <a href="{{ route('club.settings.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('club.settings.*') }}">
                            <x-icon name="key" /> Club settings
                        </a>
                    @endcan
                </div>
            @endif

            <div>
                <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-ink-500">{{ config('platform.short_name') }}</div>
                <div class="space-y-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('dashboard') }}">
                        <x-icon name="home" /> Home
                    </a>
                    <a href="{{ route('posts.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('posts.*') }}">
                        <x-icon name="news" /> Posts
                    </a>
                    <a href="{{ route('events.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav(['events.*', 'calendar.*']) }}">
                        <x-icon name="calendar" /> Calendar
                    </a>
                    @can('platform-admin')
                        <a href="{{ route('admin.clubs.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('admin.clubs.*') }}">
                            <x-icon name="list" /> All clubs
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('admin.users.*') }}">
                            <x-icon name="users" /> People &amp; access
                        </a>
                        <a href="{{ route('admin.audit-log') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('admin.audit-log') }}">
                            <x-icon name="activity" /> Security log
                        </a>
                    @endcan
                </div>
            </div>
        </nav>

        <div class="border-t border-white/10 p-4">
            <a href="{{ route('profile.security') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-white/5">
                <div class="grid size-9 place-items-center rounded-full bg-ink-700 text-sm font-semibold text-white">{{ $user->initials() }}</div>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium text-white">{{ $user->name }}</div>
                    <div class="truncate text-xs text-ink-400">{{ collect([$user->callsign, $user->isSuperAdmin() ? 'Platform admin' : $role?->label()])->filter()->implode(' · ') }}</div>
                </div>
                @if ($user->hasEnabledTwoFactorAuthentication())
                    <span title="Two-factor on" class="text-emerald-400"><x-icon name="shield" class="size-4" /></span>
                @endif
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-ink-300 hover:bg-white/5 hover:text-white">
                    <x-icon name="logout" /> Sign out
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="lg:pl-64">
        <div class="sticky top-0 z-30 flex h-14 items-center gap-4 bg-ink-950 px-4 lg:hidden">
            <button class="text-white" @click="open = true"><x-icon name="menu" /></button>
            <span class="font-semibold text-white">{{ $club?->short_name ?? config('platform.name') }}</span>
        </div>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
