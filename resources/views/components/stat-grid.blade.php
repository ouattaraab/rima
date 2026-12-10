@props([
    'cols' => 5,
])

@php
    $gridCols = match((int) $cols) {
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 md:grid-cols-3',
        4 => 'grid-cols-2 md:grid-cols-4',
        5 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5',
        6 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-6',
        default => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5',
    };
@endphp

<div {{ $attributes->merge(['class' => 'grid ' . $gridCols . ' gap-0 border-t border-b border-slate-200']) }}>
    {{ $slot }}
</div>
