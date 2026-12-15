@props(['size' => 'md'])
@php($w = ['sm' => 'w-28', 'md' => 'w-40', 'lg' => 'w-72', 'xl' => 'w-[26rem]'][$size] ?? 'w-40')
<img src="{{ asset($size === 'xl' || $size === 'lg' ? 'images/nutmeg-logo-720.png' : 'images/nutmeg-logo-360.png') }}"
     alt="{{ config('platform.name') }}, {{ config('platform.state') }}"
     {{ $attributes->merge(['class' => $w.' h-auto select-none drop-shadow-xl']) }}>
