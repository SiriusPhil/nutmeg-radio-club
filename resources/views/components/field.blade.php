@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'bag' => 'default', 'inputClass' => ''])
@php($error = $errors->getBag($bag)->first($name))
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $name }}" class="label">{{ $label }}</label>
    @endif
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               value="{{ $type === 'password' ? '' : old($name, $value) }}"
               {{ $attributes->except('class')->merge(['class' => 'input '.$inputClass.($error ? ' ring-red-400 focus:ring-red-500' : '')]) }}>
    @endif
    @if ($error)
        <p class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1 text-xs text-ink-400">{{ $hint }}</p>
    @endif
</div>
