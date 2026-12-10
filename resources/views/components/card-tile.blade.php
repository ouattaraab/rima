@props([
    'href',
    'title',
    'description' => null,
    'count' => null,
    'icon' => null,
    'tone' => 'brand',
])

@php
    $tones = [
        'brand' => ['count' => 'text-[#2DB56B]', 'hover' => 'hover:border-[#2DB56B] hover:bg-[#ECFDF5]/30', 'title' => 'group-hover:text-[#2DB56B]'],
        'info'  => ['count' => 'text-blue-600',  'hover' => 'hover:border-blue-500 hover:bg-blue-50/30',    'title' => 'group-hover:text-blue-600'],
        'warning' => ['count' => 'text-amber-600', 'hover' => 'hover:border-amber-500 hover:bg-amber-50/30', 'title' => 'group-hover:text-amber-600'],
        'purple' => ['count' => 'text-purple-600', 'hover' => 'hover:border-purple-500 hover:bg-purple-50/30', 'title' => 'group-hover:text-purple-600'],
    ];
    $t = $tones[$tone] ?? $tones['brand'];
@endphp

<a href="{{ $href }}" class="group flex items-center gap-3 bg-white px-4 py-3 transition-all {{ $t['hover'] }}">
    @if($count !== null)
        <span class="text-[22px] font-bold w-10 text-right {{ $t['count'] }}">{{ $count }}</span>
    @elseif($icon)
        <x-icon :name="$icon" size="lg" class="{{ $t['count'] }}" />
    @endif
    <div class="border-l border-slate-200 pl-3 min-w-0">
        <p class="text-[13px] font-semibold text-slate-900 transition-colors {{ $t['title'] }}">{{ $title }}</p>
        @if($description)
            <p class="text-[11px] text-slate-400 truncate">{{ $description }}</p>
        @endif
    </div>
</a>
