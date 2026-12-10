@props([
    'label' => null,
    'for' => null,
    'required' => false,
    'help' => null,
    'error' => null,
])

<div {{ $attributes->only('class') }}>
    @if($label)
        <label @if($for) for="{{ $for }}" @endif class="block text-[13px] font-medium text-slate-700 mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-700 ml-0.5">*</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if($help && !$error)
        <p class="text-[12px] text-slate-500 mt-1">{{ $help }}</p>
    @endif
    @if($error)
        <p class="text-[12px] text-rose-700 mt-1">{{ $error }}</p>
    @endif
</div>
