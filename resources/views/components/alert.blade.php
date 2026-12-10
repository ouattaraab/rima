@props([
    'type' => 'info', // info | success | warning | danger
    'title' => null,
    'dismissible' => false,
])

@php
    $styles = [
        'info'    => ['border' => '#3B82F6', 'bg' => 'bg-blue-50/60',    'text' => 'text-blue-800',    'icon' => 'information-circle'],
        'success' => ['border' => '#2DB56B', 'bg' => 'bg-emerald-50/60', 'text' => 'text-emerald-800', 'icon' => 'checkmark-circle-02'],
        'warning' => ['border' => '#F59E0B', 'bg' => 'bg-amber-50/60',   'text' => 'text-amber-800',   'icon' => 'alert-circle'],
        'danger'  => ['border' => '#DC2626', 'bg' => 'bg-rose-50/60',    'text' => 'text-rose-800',    'icon' => 'cancel-circle'],
    ];
    $s = $styles[$type] ?? $styles['info'];
@endphp

<div @if($dismissible) x-data="{ show: true }" x-show="show" x-transition x-cloak @endif
     {{ $attributes->merge(['class' => 'flex items-start gap-3 px-4 py-3 rounded-md border-l-4 ' . $s['bg']]) }}
     style="border-left-color: {{ $s['border'] }};">
    <span class="shrink-0 mt-0.5" style="color: {{ $s['border'] }};">
        <x-icon :name="$s['icon']" class="w-5 h-5" />
    </span>
    <div class="flex-1 min-w-0">
        @if($title)
            <p class="text-[13px] font-semibold {{ $s['text'] }} leading-tight mb-0.5">{{ $title }}</p>
        @endif
        <div class="text-[12.5px] {{ $s['text'] }}/90 leading-relaxed">
            {{ $slot }}
        </div>
    </div>
    @if($dismissible)
        <button @click="show = false" type="button" class="text-slate-400 hover:text-slate-600 shrink-0 cursor-pointer">
            <x-icon name="cancel-01" class="w-4 h-4" />
        </button>
    @endif
</div>
