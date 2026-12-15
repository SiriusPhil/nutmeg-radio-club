@php
$messages = array_filter([
    'success' => session('success'),
    'warning' => session('warning'),
    'error' => session('error'),
]);
$styles = [
    'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
    'error' => 'bg-red-50 text-red-800 ring-red-200',
];
@endphp
@foreach ($messages as $type => $message)
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6 flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 {{ $styles[$type] }}">
        <x-icon :name="$type === 'success' ? 'check-circle' : 'alert'" class="mt-0.5 size-5 shrink-0" />
        <div class="flex-1">{{ $message }}</div>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100"><x-icon name="x" class="size-4" /></button>
    </div>
@endforeach
