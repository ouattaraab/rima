{{-- Onglets des référentiels : catalogue et états --}}
@php
    $onglets = [
        'f42.index' => 'Référentiels',
        'f42.reports.catalog' => 'Catalogue',
        'f42.reports.in_force' => 'En vigueur',
        'f42.reports.history' => 'Historique',
        'f42.reports.scheduled_ending' => 'Échéances',
        'f42.reports.journal' => 'Journal',
    ];
@endphp
<nav class="flex flex-wrap items-center gap-1.5 mb-4" aria-label="Vues des référentiels">
    @foreach($onglets as $route => $libelle)
        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
           class="h-8 inline-flex items-center rounded-full px-3 text-[12px] font-semibold transition-colors {{ request()->routeIs($route) ? 'bg-[#009845] text-white' : 'bg-[#E8ECF2] text-slate-700 hover:bg-[#DCE2EA]' }}">{{ $libelle }}</a>
    @endforeach
</nav>
