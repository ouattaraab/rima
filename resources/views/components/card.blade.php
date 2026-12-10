@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'padding' => 'md', // sm | md | lg | none
])

@php
    $paddings = [
        'none' => '',
        'sm' => 'p-4',
        'md' => 'p-5 sm:p-6',
        'lg' => 'p-6 sm:p-8',
    ];
    $bodyPadding = $paddings[$padding] ?? $paddings['md'];
@endphp

<div {{ $attributes->merge(['class' => 'bg-white']) }}>
    @if($title || isset($header))
    <div class="flex items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-slate-100">
        @if(isset($header))
            {{ $header }}
        @else
            <div class="flex items-center gap-3 min-w-0">
                @if($icon)
                    <div class="w-9 h-9 rounded-full flex items-center justify-center bg-emerald-50 text-emerald-600 shrink-0">
                        <x-icon :name="$icon" size="sm" />
                    </div>
                @endif
                <div class="min-w-0">
                    <h3 class="font-heading text-[15px] font-bold text-slate-900 leading-tight truncate">{{ $title }}</h3>
                    @if($description)
                        <p class="text-[11.5px] text-slate-500 mt-0.5 truncate">{{ $description }}</p>
                    @endif
                </div>
            </div>
        @endif

        @if(isset($actions))
            <div class="flex items-center gap-2 shrink-0">
                {{ $actions }}
            </div>
        @endif
    </div>
    @endif

    <div class="{{ $bodyPadding }}">
        {{ $slot }}
    </div>

    @if(isset($footer))
    <div class="px-5 sm:px-6 py-3 border-t border-slate-100 bg-slate-50/50">
        {{ $footer }}
    </div>
    @endif
</div>
