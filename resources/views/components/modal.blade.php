@props([
    'id',
    'title',
    'subtitle' => null,
    'icon' => null,
    'size' => 'md', // sm | md | lg
])

@php $widths = ['sm' => 'max-w-[400px]', 'md' => 'max-w-[560px]', 'lg' => 'max-w-[800px]']; @endphp

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-titre" {{ $attributes->merge(['class' => 'prima-modal ' . ($widths[$size] ?? $widths['md'])]) }}>
    <div class="flex items-start gap-3 px-6 pt-6">
        @if($icon)
            <span class="w-10 h-10 shrink-0 rounded-md flex items-center justify-center bg-[#ECFDF5] text-[#009845]"><x-icon :name="$icon" size="lg" /></span>
        @endif
        <div class="min-w-0 flex-1">
            <h3 id="{{ $id }}-titre" class="text-[20px] leading-7 font-bold text-slate-900">{{ $title }}</h3>
            @if($subtitle)<p class="text-[13px] text-slate-500 mt-0.5">{{ $subtitle }}</p>@endif
        </div>
        <button type="button" data-modal-close class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Fermer">
            <x-icon name="cancel-01" size="md" />
        </button>
    </div>
    <div class="px-6 py-5 text-[14px] text-slate-700">{{ $slot }}</div>
    @if(isset($footer))
        <div class="flex flex-wrap justify-end gap-2 px-6 py-4 bg-[#F5F7FA]">{{ $footer }}</div>
    @endif
</dialog>
