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
    $errorCls = $hasError ? '!border-rose-500' : '';
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-[13px] font-medium text-slate-700 mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-700 ml-0.5">*</span>@endif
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
        <p class="text-[12px] text-slate-500 mt-1">{{ $help }}</p>
    @endif
    @error($name)
        <p class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>
    @enderror
</div>
