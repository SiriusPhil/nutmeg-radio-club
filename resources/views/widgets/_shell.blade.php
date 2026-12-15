<div data-widget="{{ $id }}" class="group/widget relative {{ $grid }}">
    <div x-show="editing" x-cloak class="absolute inset-0 z-10 rounded-2xl ring-2 ring-dashed ring-signal-300 pointer-events-none"></div>
    <div x-show="editing" x-cloak class="absolute -top-3 right-3 z-20 flex items-center gap-1 rounded-full bg-ink-950 px-1.5 py-1 text-white shadow-lg">
        <button type="button" data-drag class="grid size-7 cursor-grab place-items-center rounded-full hover:bg-white/15 active:cursor-grabbing" title="Drag to move"><x-icon name="grip" class="size-4" /></button>
        <div class="relative" x-data="{ o: false }" @click.outside="o = false">
            <button type="button" class="grid size-7 place-items-center rounded-full hover:bg-white/15" title="Size" @click="o = !o"><x-icon name="layout" class="size-4" /></button>
            <div x-show="o" x-cloak class="absolute right-0 top-9 w-36 overflow-hidden rounded-lg bg-white py-1 text-sm text-ink-700 shadow-xl ring-1 ring-ink-900/10">
                @foreach (\App\Models\DashboardWidget::SIZES as $size => $label)
                    <button type="button" class="flex w-full items-center justify-between px-3 py-1.5 text-left hover:bg-ink-50" @click="o = false; resize({{ $id }}, '{{ $size }}')">{{ $label }} <span x-show="sizeOf({{ $id }}) === '{{ $size }}'"><x-icon name="check" class="size-4 text-signal-600" /></span></button>
                @endforeach
            </div>
        </div>
        <button type="button" class="grid size-7 place-items-center rounded-full hover:bg-white/15" title="Settings" x-show="hasSettings({{ $id }})" @click="openSettings({{ $id }})"><x-icon name="settings" class="size-4" /></button>
        <button type="button" class="grid size-7 place-items-center rounded-full hover:bg-red-500" title="Remove" @click="remove({{ $id }})"><x-icon name="x" class="size-4" /></button>
    </div>
    <div class="h-full" :class="editing && 'pointer-events-none select-none'">{!! $body !!}</div>
</div>
