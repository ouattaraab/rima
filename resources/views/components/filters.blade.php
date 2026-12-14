@props([
    'action' => null,
    'search' => null,            // nom du paramètre de recherche, ex. "search"
    'searchPlaceholder' => 'Rechercher…',
    'keys' => [],                // paramètres de filtre, pour « Réinitialiser »
    'moreKeys' => [],            // paramètres placés dans « Plus de filtres »
])

@php
    $action = $action ?? url()->current();
    $actifs = collect(array_merge($keys, $moreKeys, array_filter([$search])))->contains(fn ($k) => filled(request($k)));
    $nbPlus = collect($moreKeys)->filter(fn ($k) => filled(request($k)))->count();
    $ouvert = $nbPlus > 0;
@endphp

{{-- Les choix s'appliquent avec « Appliquer » ; Entrée valide aussi la recherche. --}}
<form method="GET" action="{{ $action }}" data-filters x-data="{ plus: {{ $ouvert ? 'true' : 'false' }} }"
      {{ $attributes->merge(['class' => 'prima-filters mb-4']) }}>
    <div class="flex flex-wrap items-center gap-2">
        @if($search)
            <div class="relative flex-1 min-w-[220px]">
                <x-icon name="search-01" size="sm" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
                <input type="search" name="{{ $search }}" value="{{ request($search) }}" placeholder="{{ $searchPlaceholder }}" aria-label="{{ $searchPlaceholder }}" class="filter-input !pl-9">
            </div>
        @endif
        {{ $slot }}
        @if(isset($more))
            <button type="button" @click="plus = !plus" :aria-expanded="plus" class="prima-plus">
                <x-icon name="filter" size="sm" />
                <span x-text="plus ? 'Moins de filtres' : 'Plus de filtres'">Plus de filtres</span>
                @if($nbPlus)<span class="prima-plus__nb" aria-label="{{ $nbPlus }} filtre(s) actif(s)">{{ $nbPlus }}</span>@endif
                <x-icon name="arrow-down-01" size="sm" class="prima-plus__fleche" />
            </button>
        @endif
        <button type="submit" class="prima-appliquer">
            <x-icon name="tick-02" size="sm" /> Appliquer
        </button>
        @if($actifs)
            <a href="{{ $action }}" class="h-9 inline-flex items-center gap-1.5 rounded-full px-3 text-[12px] font-semibold text-slate-600 hover:bg-slate-100">
                <x-icon name="cancel-01" size="sm" /> Réinitialiser
            </a>
        @endif
    </div>
    @if(isset($more))
        <div x-show="plus" x-cloak x-transition.opacity class="prima-plus__panneau">{{ $more }}</div>
    @endif
    @isset($below)
        <div class="mt-3">{{ $below }}</div>
    @endisset
</form>
