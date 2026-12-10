@props([
    'title',
    'description' => null,
    'back' => null,
])

<div class="mb-5">
    @if($back)
    <a href="{{ $back }}" class="inline-flex items-center gap-1.5 text-[12px] text-slate-500 underline hover:text-slate-900 transition mb-4">
        <x-icon name="arrow-left-01" size="sm" />
        Retour
    </a>
    @endif

    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-[22px] leading-7 font-bold text-slate-900">{{ $title }}</h2>
            @if($description)
                <p class="text-[13px] text-slate-500 mt-0.5 max-w-[78ch]">{{ $description }}</p>
            @endif
        </div>
        @if(isset($actions))
            <div class="flex flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
