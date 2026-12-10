@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'help' => null,
    'variant' => 'default', // default | filter
    'id' => null,
])

@php
    $id = $id ?? $name;
    $value = $value ?? old($name);
    $hasError = $errors->has($name);
    $base = $variant === 'filter' ? 'filter-input w-full text-sm' : 'filter-input w-full text-[13px]';
    $errorCls = $hasError ? 'border-b-rose-400 focus:border-b-rose-500' : '';
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-500 ml-0.5">*</span>@endif
        </label>
    @endif
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        @if($value !== null) value="{{ $value }}" @endif
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        @if($required) required @endif
        @if($disabled) disabled @endif
        @if($readonly) readonly @endif
        @if($autofocus) autofocus @endif
        {{ $attributes->except('class')->merge(['class' => trim($base . ' ' . $errorCls)]) }}>
    @if($help && !$hasError)
        <p class="text-[11px] text-slate-400 mt-1">{{ $help }}</p>
    @endif
    @error($name)
        <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p>
    @enderror
</div>
