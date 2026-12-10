@props([
    'label' => null,
    'for' => null,
    'required' => false,
    'help' => null,
    'error' => null,
])

<div {{ $attributes->only('class') }}>
    @if($label)
        <label @if($for) for="{{ $for }}" @endif class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">
            {{ $label }}@if($required)<span class="text-rose-500 ml-0.5">*</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if($help && !$error)
        <p class="text-[11px] text-slate-400 mt-1">{{ $help }}</p>
    @endif
    @if($error)
        <p class="text-[12px] text-rose-500 mt-1">{{ $error }}</p>
    @endif
</div>
