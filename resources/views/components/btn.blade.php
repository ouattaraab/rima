@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-full font-medium transition-colors whitespace-nowrap';

    $sizes = [
        'sm' => 'h-9 px-4 text-[12px]',
        'md' => 'h-10 px-5 text-[13px]',
        'lg' => 'h-11 px-6 text-[14px]',
    ];

    $variants = [
        'primary' => 'bg-[#2DB56B] hover:bg-[#2AAE64] text-white',
        'secondary' => 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50',
        'ghost' => 'bg-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        'danger' => 'bg-rose-600 hover:bg-rose-700 text-white',
        'danger-outline' => 'bg-white border border-rose-200 text-rose-600 hover:bg-rose-50',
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
