{{-- Onglets de la grille des véhicules : versions et états --}}
@php
    $onglets = [
        'f41.index' => 'Versions',
        'f41.reports.active' => 'En vigueur',
        'f41.reports.history' => 'Historique par modèle',
        'f41.reports.substitutions' => 'Substitutions',
        'f41.reports.inactive_in_fleet' => 'Inactifs au parc',
        'f41.reports.to_reorient' => 'À réorienter',
    ];
@endphp
<nav class="flex flex-wrap items-center gap-1.5 mb-4" aria-label="Vues de la grille">
    @foreach($onglets as $route => $libelle)
        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
           class="h-8 inline-flex items-center rounded-full px-3 text-[12px] font-semibold transition-colors {{ request()->routeIs($route) ? 'bg-[#009845] text-white' : 'bg-[#E8ECF2] text-slate-700 hover:bg-[#DCE2EA]' }}">{{ $libelle }}</a>
    @endforeach
</nav>
