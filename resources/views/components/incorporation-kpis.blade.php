@props(['widgets' => []])

@php
    $tiles = [
        [
            'key'   => 'programmes_actifs',
            'label' => 'Programmes actifs',
            'hint'  => 'F01 - budgets publies',
            'route' => 'f01.index',
            'ability' => 'program.view',
            'icon'  => 'M3.75 3h16.5v3H3.75V3zm0 6h16.5v3H3.75V9zm0 6h16.5v3H3.75v-3z',
        ],
        [
            'key'   => 'lignes_en_preparation',
            'label' => 'Lignes en preparation',
            'hint'  => 'F01 - a sourcer',
            'route' => 'f01.index',
            'ability' => 'program.view',
            'icon'  => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'key'   => 'receptions_a_faire',
            'label' => 'Receptions a faire',
            'hint'  => 'F07 - commandes en attente',
            'route' => 'f07.index',
            'ability' => 'delivery.view',
            'icon'  => 'M3.75 7.5l2.25 2.25m0 0L8.25 12 6 14.25m-2.25-6.75L6 9.75 8.25 12M13.5 6h7.5M13.5 12h7.5M13.5 18h7.5',
        ],
        [
            'key'   => 'receptions_validees_mois',
            'label' => 'Receptions validees (mois)',
            'hint'  => 'F07 - validees ce mois',
            'route' => 'f07.index',
            'ability' => 'delivery.view',
            'icon'  => 'M4.5 12.75l6 6 9-13.5',
        ],
        [
            'key'   => 'immatriculations_en_attente',
            'label' => 'Immatriculations en attente',
            'hint'  => 'F08 - vehicules sans plaque',
            'route' => 'f08.index',
            'ability' => 'registration.view',
            'icon'  => 'M6.75 7.5h10.5M6.75 12h10.5M6.75 16.5h10.5M3.75 4.5h16.5v15H3.75z',
        ],
        [
            'key'   => 'commandes_en_cours',
            'label' => 'Commandes en cours',
            'hint'  => 'F05 - emises / partielles',
            'route' => 'f05.index',
            'ability' => 'order.view',
            'icon'  => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z',
        ],
        [
            'key'   => 'hors_budget_ouverts',
            'label' => 'Hors budget ouverts',
            'hint'  => 'F03 - demandes en circuit',
            'route' => 'f03.index',
            'ability' => 'out_of_budget.view',
            'icon'  => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        ],
        [
            'key'   => 'financements_alerte',
            'label' => 'Financements en alerte',
            'hint'  => 'F06 - credit-bail < 30 j',
            'route' => 'f06.index',
            'ability' => 'financing.view',
            'icon'  => 'M12 6v6l4 2M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z',
        ],
    ];
@endphp

<section class="mb-8">
    <div class="flex items-baseline justify-between mb-4">
        <div>
            <h2 class="text-[13px] font-semibold text-slate-900 uppercase tracking-wide">Incorporation - KPIs MVP1</h2>
            <p class="text-[12px] text-slate-400 mt-0.5">Vue d'ensemble du flux F01 / F03 / F05 / F06 / F07 / F08</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#2DB56B]/10 text-[#2DB56B] text-[11px] font-semibold px-2.5 py-1">
            <span class="w-1.5 h-1.5 rounded-full bg-[#2DB56B]"></span>
            Phase 2 - MVP1
        </span>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-4 gap-3">
        @foreach ($tiles as $tile)
            @php
                $value  = (int) ($widgets[$tile['key']] ?? 0);
                $alert  = $tile['key'] === 'financements_alerte' && $value > 0;
                $canSee = empty($tile['ability']) || (auth()->check() && auth()->user()->can($tile['ability']));
                $href   = $canSee && \Illuminate\Support\Facades\Route::has($tile['route'])
                    ? route($tile['route'])
                    : null;
                $base   = 'group relative flex flex-col justify-between bg-white p-5 transition-all';
                $classes = $href
                    ? $base . ' hover:bg-emerald-50/40 cursor-pointer'
                    : $base . ' opacity-80';
            @endphp

            @if ($href)
                <a href="{{ $href }}" class="{{ $classes }}">
            @else
                <div class="{{ $classes }}">
            @endif
                {{-- Ligne haut : chiffre a gauche, icone a droite --}}
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="flex items-baseline gap-2 min-w-0">
                        <p class="text-[32px] font-heading font-bold text-slate-900 leading-none">{{ number_format($value, 0, ',', ' ') }}</p>
                        @if ($alert)
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-red-600 px-1.5 py-0.5 bg-red-50">Alerte</span>
                        @endif
                    </div>
                    <div class="flex h-9 w-9 items-center justify-center shrink-0
                                {{ $alert ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-[#2DB56B]' }}">
                        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tile['icon'] }}" />
                        </svg>
                    </div>
                </div>

                {{-- Ligne bas : label + hint --}}
                <div>
                    <p class="text-[13px] font-semibold text-slate-900 leading-tight">{{ $tile['label'] }}</p>
                    <p class="text-[11px] text-slate-400 mt-1 uppercase tracking-wider">{{ $tile['hint'] }}</p>
                </div>
            @if ($href)
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>
</section>
