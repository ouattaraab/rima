@extends('layouts.app')

@section('title', 'Véhicules')
@section('header', 'Véhicules')

@section('content')
@php
    // État de la fiche : par défaut, fiches synchronisées et validées
    $defaultStatuses = ['synchronized', 'validated'];
    $selectedStatuses = request('form_status', $defaultStatuses);
    if (!is_array($selectedStatuses)) $selectedStatuses = [$selectedStatuses];
    $selectedStatuses = array_filter($selectedStatuses);
    // Si "all" est présent, on ignore les statuts individuels
    $isAll = empty($selectedStatuses) || in_array('all', $selectedStatuses);
    if ($isAll) $selectedStatuses = [];

    $etatsFiche = [
        'synchronized' => ['Synchronisé', 'info'],
        'validated' => ['Validé', 'brand'],
        'rejected' => ['Rejeté', 'danger'],
        'draft' => ['Brouillon', 'draft'],
    ];
    $statutsVehicule = [
        'En service' => ['En service', 'success'],
        'En reparation' => ['En réparation', 'warning'],
        'En sortie' => ['En sortie', 'warning'],
        'Sorti' => ['Sorti', 'neutral'],
        'Annule' => ['Annulé', 'danger'],
        'Reforme' => ['Sorti (réformé)', 'neutral'],
        'Cede' => ['Sorti (cédé)', 'neutral'],
    ];

    $currentSort = request('sort');
    $currentDirection = request('direction', 'asc');
    $baseParams = request()->except(['sort', 'direction', 'page']);
    $sortHref = function ($field) use ($currentSort, $currentDirection, $baseParams) {
        $dir = ($currentSort === $field && $currentDirection === 'asc') ? 'desc' : 'asc';
        return route('vehicles.index', array_merge($baseParams, ['sort' => $field, 'direction' => $dir]));
    };
    $sortMark = fn ($field) => $currentSort === $field ? ($currentDirection === 'asc' ? '↑' : '↓') : '';

    $canImport = !auth()->user()->isLimitedRole();
    $menuItem = 'flex w-full items-center gap-2 px-3 py-2 text-left text-[13px] text-slate-700 hover:bg-slate-50 cursor-pointer';

    // Fenêtres d'import
    $aide = 'Sélectionnez un fichier Excel (.xlsx, .xls) ou CSV contenant les colonnes attendues.';
    $imports = [
        'autos' => ['menu' => 'Autos', 'title' => 'Importer des autos', 'subtitle' => 'Voitures, SUV, pick-up, camions…', 'route' => 'vehicles.autos.import', 'template' => 'vehicles.autos.template', 'templateLabel' => 'Télécharger le modèle Excel', 'input' => 'auto-import-file', 'ability' => null, 'help' => $aide],
        'motos' => ['menu' => 'Motos', 'title' => 'Importer des motos', 'subtitle' => null, 'route' => 'vehicles.motos.import', 'template' => 'vehicles.motos.template', 'templateLabel' => 'Télécharger le modèle Excel', 'input' => 'moto-import-file', 'ability' => null, 'help' => $aide],
        'dfc' => ['menu' => 'Données DFC', 'title' => 'Importer les données DFC', 'subtitle' => 'Mise à jour des véhicules existants par immatriculation', 'route' => 'vehicles.dfc.import', 'template' => 'vehicles.dfc.template', 'templateLabel' => 'Télécharger le modèle DFC', 'input' => 'dfc-import-file', 'ability' => 'financial.update_dfc', 'help' => 'Fichier Excel DFC : code immo, mode de financement, banque, contrat, prélèvements.'],
        'dbcg' => ['menu' => 'Données DBCG', 'title' => 'Importer les données DBCG', 'subtitle' => 'Mise à jour des véhicules existants par immatriculation', 'route' => 'vehicles.dbcg.import', 'template' => 'vehicles.dbcg.template', 'templateLabel' => 'Télécharger le modèle DBCG', 'input' => 'dbcg-import-file', 'ability' => 'financial.update_dbcg', 'help' => 'Fichier Excel DBCG : code immo, code équipement, dates de contrat et de mise à disposition.'],
    ];
    $imports = $canImport
        ? array_filter($imports, fn ($i) => !$i['ability'] || auth()->user()->can($i['ability']))
        : [];
@endphp

<div class="space-y-4">
    <x-page-header title="Véhicules" :description="number_format($vehicles->total(), 0, ',', ' ') . ' véhicule(s) trouvé(s)'">
        @if($canImport)
        <x-slot name="actions">
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <x-btn variant="outline" icon="download-02" x-on:click="open = !open" x-bind:aria-expanded="open">
                    Exporter <x-icon name="arrow-down-01" size="sm" />
                </x-btn>
                <div x-show="open" x-cloak class="absolute left-0 lg:left-auto lg:right-0 z-20 mt-1 min-w-[180px] bg-white rounded-md shadow-xl py-1">
                    <a href="{{ route('vehicles.export') }}?{{ request()->getQueryString() }}" @click="open = false" class="{{ $menuItem }}">
                        <x-icon name="file-01" size="sm" /> Excel
                    </a>
                    <a href="{{ route('vehicles.exportPdf') }}?{{ request()->getQueryString() }}" @click="open = false" class="{{ $menuItem }}">
                        <x-icon name="pdf-01" size="sm" /> PDF
                    </a>
                </div>
            </div>
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <x-btn icon="upload-02" x-on:click="open = !open" x-bind:aria-expanded="open">
                    Importer <x-icon name="arrow-down-01" size="sm" />
                </x-btn>
                <div x-show="open" x-cloak class="absolute left-0 lg:left-auto lg:right-0 z-20 mt-1 min-w-[200px] bg-white rounded-md shadow-xl py-1">
                    @foreach($imports as $key => $import)
                        <button type="button" data-modal-open="import-{{ $key }}" @click="open = false" class="{{ $menuItem }}">
                            <x-icon name="cloud-upload" size="sm" /> {{ $import['menu'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </x-slot>
        @endif
    </x-page-header>

    <x-filters search="search" searchPlaceholder="Immatriculation, châssis, code structure…"
               :keys="['form_status', 'vehicle_status', 'vehicle_type']"
               :moreKeys="['category', 'brand', 'agent', 'structures', 'date_from', 'date_to']">
        <select name="vehicle_status" aria-label="Statut véhicule">
            <option value="">Statut véhicule : tous</option>
            @foreach($vehicleStatuses as $vs)
                <option value="{{ $vs->name }}" @selected(request('vehicle_status') === $vs->name)>{{ $statutsVehicule[$vs->name][0] ?? $vs->name }}</option>
            @endforeach
        </select>
        <select name="vehicle_type" aria-label="Type">
            <option value="">Type : tous</option>
            @foreach($vehicleTypes as $vt)
                <option value="{{ $vt->name }}" @selected(request('vehicle_type') === $vt->name)>{{ $vt->name }}</option>
            @endforeach
        </select>

        <x-slot name="more">
            <div class="prima-filtres-ligne">
            <select name="category" aria-label="Catégorie">
                <option value="">Catégorie : toutes</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->name }}" @selected(request('category') === $cat->name)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="brand" aria-label="Marque">
                <option value="">Marque : toutes</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->name }}" @selected(request('brand') === $brand->name)>{{ $brand->name }}</option>
                @endforeach
            </select>
            <select name="agent" aria-label="Agent">
                <option value="">Agent : tous</option>
                @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" @selected((string) request('agent') === (string) $agent->id)>{{ $agent->full_name }}</option>
                @endforeach
            </select>
            <div class="prima-filtres-ligne__structure w-full sm:w-72">
                <x-structure-multiselect :structures="$structures" :selected="request('structures', [])" />
            </div>
            <div class="prima-filtres-ligne__dates flex flex-wrap items-center gap-2">
                <label class="flex items-center gap-2 text-[12px] text-slate-500">Collecté du
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="filter-input">
                </label>
                <label class="flex items-center gap-2 text-[12px] text-slate-500">au
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="filter-input">
                </label>
            </div>
            </div>
        </x-slot>
        <x-slot name="below">
        {{-- État de la fiche (choix multiple) --}}
        <fieldset class="w-full flex flex-wrap items-center gap-1.5">
            <legend class="sr-only">État de la fiche</legend>
            <span class="text-[12px] font-semibold text-slate-500 mr-1" aria-hidden="true">État de la fiche</span>
            <label class="cursor-pointer">
                <input type="checkbox" id="cb-all" name="form_status[]" value="all" class="sr-only peer" data-submit
                       onchange="document.querySelectorAll('.status-cb').forEach(c => c.checked = false)"
                       @checked($isAll)>
                <span class="inline-block text-[12px] font-medium px-3 py-1.5 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 peer-checked:bg-[#2DB56B] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#009845]">Tous</span>
            </label>
            @foreach($etatsFiche as $value => [$label])
                <label class="cursor-pointer">
                    <input type="checkbox" name="form_status[]" value="{{ $value }}" class="sr-only peer status-cb" data-submit
                           onchange="document.getElementById('cb-all').checked = false"
                           @checked(in_array($value, $selectedStatuses))>
                    <span class="inline-block text-[12px] font-medium px-3 py-1.5 rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200 peer-checked:bg-[#2DB56B] peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-[#009845]">{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
        </x-slot>
    </x-filters>

    <div class="space-y-2" x-data="{
        columns: {
            chassis: {{ request('search') ? 'true' : 'false' }},
            category: true,
            type: true,
            agent: true,
            date: true,
            dbcg: true,
            dfc: true,
        },
        showColMenu: false,
    }">
        @if($vehicles->isEmpty())
            <x-empty-state title="Aucun véhicule trouvé" description="Essayez de modifier vos critères de recherche." icon="truck" />
        @else
            <div class="flex items-center justify-end gap-4 relative">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] text-slate-500">
                    <span class="font-semibold">Données DBCG et DFC :</span>
                    <span class="inline-flex items-center gap-1.5"><x-etat-donnees source="DBCG / DFC" :complet="true" /> saisies</span>
                    <span class="inline-flex items-center gap-1.5"><x-etat-donnees source="DBCG / DFC" /> à saisir</span>
                </div>
                <x-btn size="sm" variant="outline" icon="settings-02" x-on:click.stop="showColMenu = !showColMenu" x-bind:aria-expanded="showColMenu">Colonnes</x-btn>
                <div x-show="showColMenu" @click.outside="showColMenu = false" x-cloak class="absolute right-0 top-9 z-10 bg-white rounded-md shadow-xl py-1 min-w-[160px]">
                    @foreach(['chassis' => 'N° de châssis', 'category' => 'Catégorie', 'type' => 'Type', 'agent' => 'Agent', 'date' => 'Date', 'dbcg' => 'DBCG', 'dfc' => 'DFC'] as $col => $colLabel)
                        <label class="flex items-center gap-2 cursor-pointer text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">
                            <input type="checkbox" x-model="columns.{{ $col }}" class="h-3.5 w-3.5 text-[#2DB56B]"> {{ $colLabel }}
                        </label>
                    @endforeach
                </div>
            </div>

            <style>
                /* Immatriculation figée pendant le défilement horizontal */
                .vehicles-table .col-fige { position: sticky; left: 0; z-index: 1; background: var(--surface-card); }
                .vehicles-table thead .col-fige { background: #E8ECF2; z-index: 2; }
                .vehicles-table tbody tr:hover .col-fige { background: var(--surface-card-hover); }
            </style>
            <x-table class="vehicles-table">
                <thead>
                    <tr>
                        <th class="col-fige"><a href="{{ $sortHref('registration_number') }}">Immatriculation {{ $sortMark('registration_number') }}</a></th>
                        <th><a href="{{ $sortHref('brand') }}">Marque / Modèle {{ $sortMark('brand') }}</a></th>
                        <th x-show="columns.chassis">N° de châssis</th>
                        <th x-show="columns.category"><a href="{{ $sortHref('category') }}">Catégorie {{ $sortMark('category') }}</a></th>
                        <th x-show="columns.type"><a href="{{ $sortHref('vehicle_type') }}">Type {{ $sortMark('vehicle_type') }}</a></th>
                        <th><a href="{{ $sortHref('form_status') }}">État de la fiche {{ $sortMark('form_status') }}</a></th>
                        <th><a href="{{ $sortHref('status') }}">Statut véhicule {{ $sortMark('status') }}</a></th>
                        <th x-show="columns.agent"><a href="{{ $sortHref('collected_by') }}">Agent {{ $sortMark('collected_by') }}</a></th>
                        <th x-show="columns.date"><a href="{{ $sortHref('collected_at') }}">Date {{ $sortMark('collected_at') }}</a></th>
                        <th x-show="columns.dbcg">DBCG</th>
                        <th x-show="columns.dfc">DFC</th>
                        <th class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vehicles as $vehicle)
                        @php
                            [$fLabel, $fTone] = $etatsFiche[$vehicle->form_status] ?? [$vehicle->form_status, 'neutral'];
                            [$vLabel, $vTone] = $statutsVehicule[$vehicle->status] ?? [$vehicle->status, 'neutral'];
                        @endphp
                        <tr class="cursor-pointer" onclick="window.location='{{ route('vehicles.show', $vehicle) }}'">
                            <td class="col-fige whitespace-nowrap font-semibold">{{ $vehicle->registration_number ?: 'Sans immatriculation' }}</td>
                            <td class="whitespace-nowrap">{{ $vehicle->brand }} {{ $vehicle->model }}</td>
                            <td x-show="columns.chassis" class="whitespace-nowrap font-mono" title="{{ $vehicle->chassis_number }}">{{ $vehicle->chassis_number ? Str::limit($vehicle->chassis_number, 12) : '—' }}</td>
                            <td x-show="columns.category" class="whitespace-nowrap">{{ $vehicle->category ?? '—' }}</td>
                            <td x-show="columns.type" class="whitespace-nowrap">{{ $vehicle->vehicle_type }}</td>
                            <td class="whitespace-nowrap">
                                <x-badge :tone="$fTone">{{ $fLabel }}</x-badge>
                                @if($vehicle->data_origin === 'import')
                                    <x-badge size="sm">Importé</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($vehicle->status)
                                    <x-badge :tone="$vTone">{{ $vLabel }}</x-badge>
                                @else
                                    —
                                @endif
                            </td>
                            <td x-show="columns.agent" class="whitespace-nowrap" title="{{ $vehicle->collector?->full_name }}">{{ $vehicle->collector ? Str::limit($vehicle->collector->full_name, 18) : '—' }}</td>
                            <td x-show="columns.date" class="whitespace-nowrap">{{ $vehicle->collected_at?->format('d/m/Y') ?? '—' }}</td>
                            <td x-show="columns.dbcg">
                                <x-etat-donnees source="DBCG" :complet="(bool) $vehicle->is_dbcg_complete" />
                            </td>
                            <td x-show="columns.dfc">
                                <x-etat-donnees source="DFC" :complet="(bool) $vehicle->is_dfc_complete" />
                            </td>
                            <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('vehicles.show', $vehicle)">Ouvrir</x-btn></td>
                        </tr>
                    @endforeach
                </tbody>
                @if($vehicles->hasPages())
                    <x-slot name="footer"><div class="w-full py-2">{{ $vehicles->links() }}</div></x-slot>
                @endif
            </x-table>
        @endif
    </div>

    {{-- Fenêtres d'import --}}
    @foreach($imports as $key => $import)
        <x-modal id="import-{{ $key }}" :title="$import['title']" :subtitle="$import['subtitle']" icon="cloud-upload">
            <form id="form-import-{{ $key }}" action="{{ route($import['route']) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <p class="text-[13px] text-slate-600">{{ $import['help'] }}</p>
                <a href="{{ route($import['template']) }}" class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#009845] underline">
                    <x-icon name="download-02" size="sm" /> {{ $import['templateLabel'] }}
                </a>
                <x-form-field label="Fichier" :for="$import['input']" :required="true">
                    <input type="file" name="file" id="{{ $import['input'] }}" accept=".xlsx,.xls,.csv" required class="w-full text-[13px]">
                </x-form-field>
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn type="submit" form="form-import-{{ $key }}">Importer</x-btn>
            </x-slot>
        </x-modal>
    @endforeach
</div>
@endsection
