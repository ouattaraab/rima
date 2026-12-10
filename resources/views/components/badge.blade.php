@props([
    'tone' => 'neutral',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'text-[10px] px-1.5 py-0.5',
        'md' => 'text-[11px] px-2 py-0.5',
    ];

    $tones = [
        'neutral' => 'bg-slate-100 text-slate-600 border border-slate-200',
        'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 border border-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 border border-rose-200',
        'info' => 'bg-sky-50 text-sky-700 border border-sky-200',
        'brand' => 'bg-[#ECFDF5] text-[#009845] border border-[#2DB56B]/40',
        'draft' => 'bg-slate-50 text-slate-500 border border-slate-200',
        'indigo' => 'bg-indigo-50 text-indigo-600 border border-indigo-200',
    ];

    $classes = 'inline-flex items-center gap-1 rounded-full font-semibold uppercase tracking-wide ' .
               ($sizes[$size] ?? $sizes['md']) . ' ' .
               ($tones[$tone] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</span>
