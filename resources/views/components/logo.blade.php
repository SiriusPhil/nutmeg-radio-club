@props(['dark' => false])
<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    <div class="grid size-10 place-items-center rounded-xl bg-gradient-to-br from-signal-400 to-signal-600 text-white shadow-lg shadow-signal-500/30">
        <x-icon name="radio" class="size-6" />
    </div>
    <div class="leading-tight">
        <div class="text-lg font-bold tracking-tight {{ $dark ? 'text-ink-900' : 'text-white' }}">{{ config('gbarc.club_short') }}</div>
        <div class="text-[11px] font-medium uppercase tracking-widest {{ $dark ? 'text-ink-400' : 'text-ink-300' }}">Control Panel</div>
    </div>
</div>
