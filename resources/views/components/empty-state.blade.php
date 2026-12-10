@props([
    'title' => 'Aucun résultat',
    'description' => null,
    'icon' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'prima-card flex flex-col items-center justify-center text-center px-6 py-12']) }}>
    @if($icon)
        <div class="mb-4 w-14 h-14 rounded-md flex items-center justify-center bg-white text-slate-400">
            <x-icon :name="$icon" size="2xl" />
        </div>
    @endif
    <p class="font-heading text-[16px] font-bold text-slate-900">{{ $title }}</p>
    @if($description)
        <p class="text-[13px] text-slate-500 mt-1 max-w-[48ch]">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionHref)
        <div class="mt-5">
            <x-btn :href="$actionHref" variant="primary" size="sm">{{ $actionLabel }}</x-btn>
        </div>
    @endif
</div>
