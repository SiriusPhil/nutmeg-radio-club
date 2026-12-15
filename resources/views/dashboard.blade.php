@php
    $payload = $widgets->map(fn ($w) => [
        'id' => $w->id, 'widget' => $w->widget, 'name' => $w->definition()->name(), 'size' => $w->size, 'grid' => $w->gridClass(),
        'fields' => $w->definition()->settings(auth()->user()), 'values' => $w->options(),
    ])->values();
    $urls = [
        'store' => route('dashboard.widgets.store'),
        'item' => route('dashboard.widgets.update', '__ID__'),
        'order' => route('dashboard.widgets.reorder'),
    ];
@endphp
<x-layouts.app title="Home">
    <div x-data="homeDashboard({ urls: @js($urls), widgets: @js($payload) })" @keydown.escape.window="settingsFor = null; adding = false">
        <div class="mb-6 flex flex-wrap items-center justify-end gap-2">
            <template x-if="!editing">
                <button type="button" class="btn-ghost py-1.5 text-xs" @click="editing = true"><x-icon name="layout" class="size-4" /> Customize</button>
            </template>
            <template x-if="editing">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-2 text-sm text-ink-500">Drag widgets by <x-icon name="grip" class="inline size-4" />, resize, set up or remove them. Changes save as you go.</span>
                    <button type="button" class="btn-ghost py-1.5 text-xs" @click="adding = true"><x-icon name="plus" class="size-4" /> Add widget</button>
                    <form method="POST" action="{{ route('dashboard.reset') }}" onsubmit="return confirm('Go back to the standard home page? Your widgets and their settings will be replaced.')">
                        @csrf <button class="btn-ghost py-1.5 text-xs">Reset</button>
                    </form>
                    @if (auth()->user()->isSuperAdmin())
                        <form method="POST" action="{{ route('dashboard.save-default') }}" onsubmit="return confirm('Make your layout the standard home page for everyone who hasn\'t customized theirs, and for new members?')">
                            @csrf <button class="btn-ghost py-1.5 text-xs">Make this everyone's default</button>
                        </form>
                    @endif
                    <button type="button" class="btn-dark py-1.5 text-xs" @click="editing = false">Done</button>
                </div>
            </template>
        </div>

        <div x-ref="grid" class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-6">
            @foreach ($widgets as $w)
                @include('widgets._shell', ['id' => $w->id, 'grid' => $w->gridClass(), 'body' => $rendered[$w->id]])
            @endforeach
        </div>

        <div x-show="widgets.length === 0" x-cloak class="card p-14 text-center">
            <p class="font-medium text-ink-700">Your home page is empty.</p>
            <button type="button" class="btn-primary mt-4" @click="editing = true; adding = true"><x-icon name="plus" class="size-4" /> Add a widget</button>
        </div>

        <template id="widget-shell">@include('widgets._shell', ['id' => '__ID__', 'grid' => '__GRID__', 'body' => '__BODY__'])</template>

        {{-- Add a widget --}}
        <div x-show="adding" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink-950/50 p-4 pt-20" @click.self="adding = false">
            <div class="w-full max-w-3xl rounded-2xl bg-white p-6 shadow-2xl" x-trap.noscroll="adding">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-bold">Add a widget</h2>
                    <button type="button" class="text-ink-400 hover:text-ink-700" @click="adding = false"><x-icon name="x" /></button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($catalog as $item)
                        <button type="button" class="flex items-start gap-3 rounded-xl p-4 text-left ring-1 ring-ink-200 transition hover:bg-ink-50 hover:ring-signal-300 disabled:opacity-50" :disabled="busy" @click="add('{{ $item['key'] }}')">
                            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-signal-50 text-signal-600"><x-icon :name="$item['icon']" class="size-5" /></span>
                            <span><span class="block font-semibold text-ink-900">{{ $item['name'] }}</span><span class="block text-sm text-ink-500">{{ $item['description'] }}</span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Widget settings --}}
        <div x-show="settingsFor" x-cloak class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-ink-950/50 p-4 pt-24" @click.self="settingsFor = null">
            <template x-if="settingsFor">
                <form class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl" @submit.prevent="saveSettings()">
                    <h2 class="text-lg font-bold" x-text="settingsFor.name + ' settings'"></h2>
                    <template x-for="(f, name) in settingsFor.fields" :key="name">
                        <div>
                            <template x-if="f.type === 'checkbox'">
                                <label class="flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" x-model="form[name]" class="rounded border-ink-300 text-signal-600 focus:ring-signal-500"> <span x-text="f.label"></span></label>
                            </template>
                            <template x-if="f.type !== 'checkbox'">
                                <label class="label" x-text="f.label"></label>
                            </template>
                            <template x-if="f.type === 'text'"><input x-model="form[name]" class="input" :placeholder="name === 'title' ? settingsFor.name : ''"></template>
                            <template x-if="f.type === 'number'"><input type="number" x-model.number="form[name]" :min="f.min" :max="f.max" class="input w-28"></template>
                            <template x-if="f.type === 'textarea'"><textarea x-model="form[name]" rows="6" class="input font-mono text-xs"></textarea></template>
                            <template x-if="f.type === 'select'">
                                <select x-model="form[name]" class="input">
                                    <template x-for="(label, value) in f.options" :key="value"><option :value="value" x-text="label" :selected="String(form[name]) === String(value)"></option></template>
                                </select>
                            </template>
                        </div>
                    </template>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn-ghost" @click="settingsFor = null">Cancel</button>
                        <button class="btn-primary" :disabled="busy">Save</button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</x-layouts.app>
