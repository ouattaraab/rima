@props([
    'name',
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'rows' => 3,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'help' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $value = $value ?? old($name);
    $hasError = $errors->has($name);
    $base = 'w-full px-3 py-2 bg-[#F8FAF8] border-0 border-b-[1.5px] border-slate-200 focus:border-[#2DB56B] focus:outline-none text-[13px] text-slate-700 placeholder:text-slate-400 transition';
    $errorCls = $hasError ? 'border-rose-400 focus:border-rose-500' : '';
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-500 ml-0.5">*</span>@endif
        </label>
    @endif
    <textarea
        name="{{ $name }}"
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        @if($required) required @endif
        @if($disabled) disabled @endif
        @if($readonly) readonly @endif
        {{ $attributes->except('class')->merge(['class' => trim($base . ' ' . $errorCls)]) }}>{{ $value }}</textarea>
    @if($help && !$hasError)
        <p class="text-[11px] text-slate-400 mt-1">{{ $help }}</p>
    @endif
    @error($name)
        <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p>
    @enderror
</div>
