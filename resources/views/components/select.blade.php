@props([
    'name',
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'help' => null,
    'options' => null, // array ['key' => 'label'] or null => use slot
    'id' => null,
])

@php
    $id = $id ?? $name;
    $value = $value ?? old($name);
    $hasError = $errors->has($name);
    $base = 'filter-input w-full text-[13px]';
    $errorCls = $hasError ? 'border-b-rose-400 focus:border-b-rose-500' : '';
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-500 ml-0.5">*</span>@endif
        </label>
    @endif
    <select
        name="{{ $name }}"
        id="{{ $id }}"
        @if($required) required @endif
        @if($disabled) disabled @endif
        {{ $attributes->except('class')->merge(['class' => trim($base . ' ' . $errorCls)]) }}>
        @if($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @if(is_array($options))
            @foreach($options as $k => $v)
                <option value="{{ $k }}" @selected((string)$value === (string)$k)>{{ $v }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>
    @if($help && !$hasError)
        <p class="text-[11px] text-slate-400 mt-1">{{ $help }}</p>
    @endif
    @error($name)
        <p class="text-[12px] text-rose-500 mt-1">{{ $message }}</p>
    @enderror
</div>
