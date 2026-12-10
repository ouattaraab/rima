@props([
    'action' => null,
    'method' => 'GET',
    'collapsible' => false,
])

<form method="{{ $method }}" @if($action) action="{{ $action }}" @endif
    {{ $attributes->merge(['class' => 'bg-white p-4 mb-5']) }}>
    @csrf

    <div class="flex items-center justify-between gap-3 mb-3">
        <div class="flex items-center gap-2">
            <x-icon name="filter" size="sm" class="text-slate-400" />
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Filtres</span>
        </div>
        @if(isset($reset))
            <div class="flex items-center gap-1.5">
                {{ $reset }}
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        {{ $slot }}
    </div>

    @if(isset($actions))
        <div class="flex items-center gap-2 mt-4 pt-3 border-t border-slate-100">
            {{ $actions }}
        </div>
    @endif
</form>
