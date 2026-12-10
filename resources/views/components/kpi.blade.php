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
        'default' => 'text-slate-900',
        'success' => 'text-[#2DB56B]',
        'warning' => 'text-amber-600',
        'danger' => 'text-rose-600',
        'info' => 'text-sky-600',
        'muted' => 'text-slate-400',
    ];
    $valueClass = $tones[$tone] ?? $tones['default'];
    $body = '
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-3xl font-bold ' . $valueClass . '">' . e($value) . '</p>
                <p class="text-[11px] text-slate-400 uppercase tracking-wide mt-1">' . e($label) . '</p>
                ' . ($hint ? '<p class="text-[11px] text-slate-500 mt-1">' . e($hint) . '</p>' : '') . '
            </div>
            ' . ($icon ? '<svg class="w-[18px] h-[18px] shrink-0 text-slate-300" fill="none" aria-hidden="true"><use href="' . asset('assets/icons.svg') . '#i-' . e(ltrim($icon, 'i-')) . '"></use></svg>' : '') . '
        </div>';
@endphp

@if($href)
    <a href="{{ $href }}" class="p-5 border-l border-dashed border-slate-200 first:border-l-0 hover:bg-slate-50/50 transition-colors">
        {!! $body !!}
    </a>
@else
    <div class="p-5 border-l border-dashed border-slate-200 first:border-l-0">
        {!! $body !!}
    </div>
@endif
