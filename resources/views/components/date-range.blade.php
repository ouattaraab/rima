@props([
    'fromName' => 'date_from',
    'toName' => 'date_to',
    'fromValue' => null,
    'toValue' => null,
    'label' => 'Période',
])

@php
    $fromValue = $fromValue ?? request($fromName);
    $toValue = $toValue ?? request($toName);
@endphp

<div {{ $attributes->only('class') }}>
    @if($label)
    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">{{ $label }}</label>
    @endif
    <div class="flex items-center gap-2">
        <div class="relative flex-1 min-w-0">
            <input type="date" name="{{ $fromName }}" value="{{ $fromValue }}"
                   placeholder="jj/mm/aaaa"
                   class="filter-input h-10 w-full text-[13px]">
        </div>
        <span class="text-[11px] text-slate-400 font-medium uppercase tracking-wide shrink-0">au</span>
        <div class="relative flex-1 min-w-0">
            <input type="date" name="{{ $toName }}" value="{{ $toValue }}"
                   placeholder="jj/mm/aaaa"
                   class="filter-input h-10 w-full text-[13px]">
        </div>
    </div>
</div>
