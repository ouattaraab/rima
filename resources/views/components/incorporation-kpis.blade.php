@props(['widgets' => []])

@php
    $tiles = [
        ['key' => 'programmes_actifs',           'label' => 'Programmes actifs',           'hint' => 'Budgets publiés',                 'route' => 'f01.index', 'ability' => 'program.view',       'icon' => 'invoice-03'],
        ['key' => 'lignes_en_preparation',       'label' => 'Lignes en préparation',       'hint' => 'À sourcer',                       'route' => 'f01.index', 'ability' => 'program.view',       'icon' => 'check-list'],
        ['key' => 'receptions_a_faire',          'label' => 'Réceptions à faire',          'hint' => 'Commandes en attente',            'route' => 'f07.index', 'ability' => 'delivery.view',      'icon' => 'truck'],
        ['key' => 'receptions_validees_mois',    'label' => 'Réceptions validées (mois)',  'hint' => 'Validées ce mois',                'route' => 'f07.index', 'ability' => 'delivery.view',      'icon' => 'checkmark-circle-02'],
        ['key' => 'immatriculations_en_attente', 'label' => 'Immatriculations en attente', 'hint' => 'Véhicules sans plaque',           'route' => 'f08.index', 'ability' => 'registration.view',  'icon' => 'tag-01'],
        ['key' => 'commandes_en_cours',          'label' => 'Commandes en cours',          'hint' => 'Émises ou partielles',            'route' => 'f05.index', 'ability' => 'order.view',         'icon' => 'invoice-01'],
        ['key' => 'hors_budget_ouverts',         'label' => 'Hors budget ouverts',         'hint' => 'Demandes en circuit',             'route' => 'f03.index', 'ability' => 'out_of_budget.view', 'icon' => 'flag-01'],
        ['key' => 'financements_alerte',         'label' => 'Financements en alerte',      'hint' => 'Crédit-bail à moins de 30 jours', 'route' => 'f06.index', 'ability' => 'financing.view',     'icon' => 'wallet-01'],
    ];
@endphp

<section class="space-y-2">
    <div>
        <h3 class="font-heading text-[15px] font-bold text-slate-900">Incorporation des véhicules</h3>
        <p class="text-[12px] text-slate-500">Du programme budgétaire à la mise en parc.</p>
    </div>

    <x-stat-grid :cols="4">
        @foreach ($tiles as $tile)
            @php
                $value  = (int) ($widgets[$tile['key']] ?? 0);
                $alert  = $tile['key'] === 'financements_alerte' && $value > 0;
                $canSee = empty($tile['ability']) || (auth()->check() && auth()->user()->can($tile['ability']));
                $href   = $canSee && \Illuminate\Support\Facades\Route::has($tile['route'])
                    ? route($tile['route'])
                    : null;
            @endphp
            <x-kpi :label="$tile['label']" :value="number_format($value, 0, ',', ' ')" :hint="$tile['hint']"
                   :icon="$tile['icon']" :tone="$alert ? 'danger' : 'default'" :href="$href" />
        @endforeach
    </x-stat-grid>
</section>
