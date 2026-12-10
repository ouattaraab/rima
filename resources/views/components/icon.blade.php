@props([
    'name' => 'home-01',
    'size' => 'md',
    'class' => '',
])

@php
    $sizes = [
        'xs' => 'w-3 h-3',
        'sm' => 'w-3.5 h-3.5',
        'md' => 'w-[18px] h-[18px]',
        'lg' => 'w-5 h-5',
        'xl' => 'w-6 h-6',
        '2xl' => 'w-8 h-8',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $iconName = 'i-' . preg_replace('/^i-/', '', $name);
@endphp

<svg {{ $attributes->merge(['class' => trim($sizeClass . ' shrink-0 ' . $class)]) }}
     fill="none"
     aria-hidden="true">
    <use href="{{ asset('assets/icons.svg') }}#{{ $iconName }}"></use>
</svg>
