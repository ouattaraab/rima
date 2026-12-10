@props([
    'name' => 'q',
    'placeholder' => 'Rechercher...',
    'value' => null,
    'size' => 'md',
])

@php
    $value = $value ?? request($name);
    $heights = ['sm' => 'h-9', 'md' => 'h-10', 'lg' => 'h-11'];
    $h = $heights[$size] ?? $heights['md'];
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'relative']) }}>
    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
        <x-icon name="search-01" size="sm" />
    </span>
    <input
        type="search"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        class="filter-input {{ $h }} w-full !pl-9 text-[13px]">
</div>
