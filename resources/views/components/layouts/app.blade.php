@props(['title' => null])
@php
    $user = auth()->user();
    $modules = collect(config('gbarc.modules'))->filter(fn ($m) => Gate::allows($m['ability']));
    $nav = fn ($pattern) => request()->routeIs($pattern)
        ? 'bg-white/10 text-white'
        : 'text-ink-300 hover:bg-white/5 hover:text-white';
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('gbarc.club_short') }} Control Panel</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23f5790b' stroke-width='2.5' stroke-linecap='round'><path d='M4.9 19.1C1 15.2 1 8.8 4.9 4.9'/><path d='M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5'/><circle cx='12' cy='12' r='2'/><path d='M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5'/><path d='M19.1 4.9C23 8.8 23 15.1 19.1 19'/></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full">
<div x-data="{ open: false }" class="min-h-full">
    {{-- Sidebar --}}
    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden" @click="open = false"></div>
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-ink-950 transition-transform lg:translate-x-0">
        <div class="flex h-20 items-center justify-between px-6">
            <a href="{{ route('dashboard') }}"><x-logo /></a>
            <button class="text-ink-300 lg:hidden" @click="open = false"><x-icon name="x" /></button>
        </div>

        <nav class="flex-1 space-y-8 overflow-y-auto px-4 py-4">
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('dashboard') }}">
                    <x-icon name="home" /> Dashboard
                </a>
            </div>

            @if ($modules->isNotEmpty())
                <div>
                    <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-ink-500">Club apps</div>
                    <div class="space-y-1">
                        @foreach ($modules as $module)
                            <a href="{{ route($module['route']) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav($module['active']) }}">
                                <x-icon :name="$module['icon']" /> {{ $module['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @can('manage-users')
                <div>
                    <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-ink-500">Administration</div>
                    <div class="space-y-1">
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('admin.users.*') }}">
                            <x-icon name="users" /> Users
                        </a>
                        <a href="{{ route('admin.audit-log') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $nav('admin.audit-log') }}">
                            <x-icon name="activity" /> Security log
                        </a>
                    </div>
                </div>
            @endcan
        </nav>

        <div class="border-t border-white/10 p-4">
            <a href="{{ route('profile.security') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-white/5">
                <div class="grid size-9 place-items-center rounded-full bg-ink-700 text-sm font-semibold text-white">{{ $user->initials() }}</div>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium text-white">{{ $user->name }}</div>
                    <div class="truncate text-xs text-ink-400">{{ $user->callsign ?? $user->role->label() }}</div>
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
            <span class="font-semibold text-white">{{ config('gbarc.club_short') }}</span>
        </div>
        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
