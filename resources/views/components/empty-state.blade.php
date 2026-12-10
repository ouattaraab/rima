@props([
    'title' => 'Aucun résultat',
    'description' => null,
    'icon' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center px-6 py-16']) }}>
    @if($icon)
        <div class="mb-4 text-slate-300">
            <x-icon :name="$icon" size="2xl" />
        </div>
    @endif
    <p class="text-[13px] font-medium text-slate-900">{{ $title }}</p>
    @if($description)
        <p class="text-[12px] text-slate-400 mt-1 max-w-sm">{{ $description }}</p>
    @endif
    @if($actionLabel && $actionHref)
        <div class="mt-5">
            <x-btn :href="$actionHref" variant="primary" size="sm">{{ $actionLabel }}</x-btn>
        </div>
    @endif
</div>
