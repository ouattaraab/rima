@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'default',
    'href' => null,
    'icon' => null,
])

@php
    $tones = [
        'default' => 'text-slate-900', 'success' => 'text-[#009845]', 'warning' => 'text-amber-700',
        'danger' => 'text-rose-700', 'info' => 'text-sky-700', 'muted' => 'text-slate-400',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'prima-card flex flex-col gap-2 p-5' . ($href ? ' prima-card-link' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-micro font-semibold text-slate-500 pt-1">{{ $label }}</p>
        @if($icon)
            <span class="w-10 h-10 shrink-0 rounded-md flex items-center justify-center bg-white text-[#009845]">
                <x-icon :name="$icon" size="lg" />
            </span>
        @endif
    </div>
    <p class="text-kpi {{ $tones[$tone] ?? $tones['default'] }}">{{ $value }}</p>
    @if($hint)<p class="text-[12px] text-slate-500">{{ $hint }}</p>@endif
</{{ $tag }}>
