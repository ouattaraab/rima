@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'type' => 'button',
])

@php
    // Angles droits, majuscules : repris des boutons de la plateforme POC.
    $base = 'inline-flex items-center justify-center gap-2 font-bold uppercase tracking-[0.03em] transition-colors whitespace-nowrap cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';

    $sizes = [
        'sm' => 'h-9 px-4 text-[12px]',
        'md' => 'h-11 px-5 text-[13px]',
        'lg' => 'h-12 px-6 text-[14px]',
    ];

    $variants = [
        'primary' => 'bg-[#2DB56B] hover:bg-[#009845] text-white',
        'secondary' => 'bg-[#E8ECF2] hover:bg-[#DCE2EA] text-slate-800',
        'outline' => 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50',
        'ghost' => 'bg-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-100',
        'danger' => 'bg-rose-700 hover:bg-rose-800 text-white',
        'danger-outline' => 'bg-white border border-rose-300 text-rose-700 hover:bg-rose-50',
    ];

    $classes = trim($base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['primary']));
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon) <x-icon :name="$icon" size="sm" /> @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon) <x-icon :name="$icon" size="sm" /> @endif
        {{ $slot }}
    </button>
@endif
