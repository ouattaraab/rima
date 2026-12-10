@props([
    'title',
    'description' => null,
])

<section {{ $attributes->merge(['class' => 'grid grid-cols-1 lg:grid-cols-3 gap-8 py-8 border-t border-slate-100 first:border-t-0 first:pt-0']) }}>
    <div class="lg:col-span-1">
        <h3 class="text-[14px] font-semibold text-slate-900">{{ $title }}</h3>
        @if($description)
            <p class="text-[12px] text-slate-500 mt-1">{{ $description }}</p>
        @endif
    </div>
    <div class="lg:col-span-2 space-y-5">
        {{ $slot }}
    </div>
</section>
