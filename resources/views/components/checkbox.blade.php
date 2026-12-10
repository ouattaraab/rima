@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'help' => null,
    'id' => null,
])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="inline-flex items-start gap-2 cursor-pointer select-none">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            @if($checked || old($name)) checked @endif
            @if($disabled) disabled @endif
            {{ $attributes->except('class')->merge(['class' => 'mt-0.5 w-4 h-4 border-slate-300 text-[#2DB56B] focus:ring-[#2DB56B]/30']) }}>
        @if($label)
            <span class="text-[13px] text-slate-700">{{ $label }}@if($hasError)<span class="text-rose-500 ml-0.5">*</span>@endif</span>
        @endif
    </label>
    @if($help && !$hasError)
        <p class="text-[11px] text-slate-400 mt-1 pl-6">{{ $help }}</p>
    @endif
    @error($name)
        <p class="text-[12px] text-rose-500 mt-1 pl-6">{{ $message }}</p>
    @enderror
</div>
