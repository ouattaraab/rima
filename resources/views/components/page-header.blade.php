@props([
    'title',
    'description' => null,
    'back' => null,
])

<div class="mb-6">
    @if($back)
    <a href="{{ $back }}" class="inline-flex items-center gap-1.5 text-[12px] text-slate-500 underline hover:text-slate-900 transition mb-4">
        <x-icon name="arrow-left-01" size="sm" />
        Retour
    </a>
    @endif

    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-[20px] font-semibold text-slate-900 leading-tight">{{ $title }}</h2>
            @if($description)
                <p class="text-[13px] text-slate-500 mt-1 leading-relaxed">{{ $description }}</p>
            @endif
        </div>
        @if(isset($actions))
            <div class="flex flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
