@extends('layouts.app')

@section('title', 'Rapport de conformité')
@section('header', 'Rapport de conformité')

@section('content')
@php
    $tabs = [
        'insurance' => ['label' => 'Assurances expirées', 'count' => $expiredInsurance->count(), 'icon' => 'shield-user'],
        'inspection' => ['label' => 'Contrôle technique expiré', 'count' => $expiredInspection->count(), 'icon' => 'wrench-01'],
        'registration' => ['label' => 'Sans immatriculation', 'count' => $noRegistration->count(), 'icon' => 'tag-01'],
        'noinsurance' => ['label' => 'En service sans assurance', 'count' => $noInsurance->count(), 'icon' => 'alert-02'],
    ];
    $totalAnomalies = collect($tabs)->sum('count');
    $firstActive = collect($tabs)->search(fn($t) => $t['count'] > 0);
    if ($firstActive === false) $firstActive = 'insurance';
    $perPage = 15;

    // Structures actives pour l'affichage CI - Exploitation (Direction)
    $structures = \App\Domain\Referential\Models\Structure::where('is_active', true)->orderBy('code')->get();
    $structureLookup = $structures->keyBy('code');
@endphp

<div class="space-y-4" x-data="{
    activeTab: '{{ $firstActive }}',
    search: '',
    structureFilter: '',
    pages: { insurance: 1, inspection: 1, registration: 1, noinsurance: 1 },
    perPage: {{ $perPage }},
    totalPages(count) { return Math.ceil(count / this.perPage) || 1; },
    showRow(tab, index, el) {
        if (el) {
            if (this.search) {
                const text = el.getAttribute('data-search') || el.textContent;
                if (!text.toLowerCase().includes(this.search.toLowerCase())) return false;
            }
            if (this.structureFilter) {
                const struct = el.getAttribute('data-structure') || '';
                if (struct !== this.structureFilter) return false;
            }
        }
        return true;
    },
    goTo(tab, page) { this.pages[tab] = page; }
}">

    <x-page-header title="Conformité réglementaire" description="Anomalies détectées sur le parc.">
        <x-slot name="actions">
            <x-btn variant="outline" icon="download-02" :href="route('reports.compliance.export')">Exporter Excel</x-btn>
        </x-slot>
    </x-page-header>

    {{-- Indicateurs cliquables (onglets) --}}
    <p class="prima-consigne">
        <x-icon name="information-circle" size="sm" />
        <span><strong>Cliquez sur une carte</strong> pour afficher la liste des véhicules concernés.</span>
    </p>

    <x-stat-grid :cols="4">
        @foreach($tabs as $key => $tab)
            <x-kpi :label="$tab['label']" :value="$tab['count']" :icon="$tab['icon']" :tone="$tab['count'] > 0 ? 'danger' : 'default'"
                   role="button" tabindex="0"
                   x-on:click="activeTab = '{{ $key }}'; pages['{{ $key }}'] = 1"
                   x-on:keydown.enter="activeTab = '{{ $key }}'; pages['{{ $key }}'] = 1"
                   x-bind:aria-pressed="activeTab === '{{ $key }}'"
                   class="prima-card-link prima-onglet cursor-pointer">
                <span class="prima-kpi__action" x-show="activeTab !== '{{ $key }}'">Voir la liste <x-icon name="arrow-right-01" size="sm" /></span>
                <span class="prima-kpi__action" x-show="activeTab === '{{ $key }}'" x-cloak>Liste affichée ci-dessous <x-icon name="arrow-down-01" size="sm" /></span>
            </x-kpi>
        @endforeach
    </x-stat-grid>

    {{-- Recherche et filtre structure (instantanés, sans rechargement) --}}
    <div class="prima-filters flex flex-wrap items-center gap-2">
        <div class="relative flex-1 min-w-[220px]">
            <x-icon name="search-01" size="sm" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
            <input type="search" x-model="search" placeholder="Rechercher par immatriculation, marque…" aria-label="Rechercher" class="filter-input !pl-9">
        </div>
        <select x-model="structureFilter" aria-label="Structure">
            <option value="">Structure : toutes</option>
            @foreach($structures as $struct)
                <option value="{{ $struct->code }}">{{ $struct->code }} - {{ $struct->name }}</option>
            @endforeach
        </select>
        <x-btn size="sm" variant="ghost" icon="cancel-01" x-show="search.length > 0 || structureFilter" x-cloak x-on:click="search = ''; structureFilter = ''">Réinitialiser</x-btn>
    </div>

    <h3 class="font-heading text-[15px] font-bold text-slate-900">
        <span x-text="({{ \Illuminate\Support\Js::from(collect($tabs)->map(fn ($t) => $t['label'])) }})[activeTab]"></span>
    </h3>

    {{-- Assurances expirées --}}
    <div x-show="activeTab === 'insurance'" x-cloak>
        @if($expiredInsurance->count())
            <x-table>
                <thead>
                    <tr>
                        <th>Immatriculation</th>
                        <th>Marque / Modèle</th>
                        <th>Compagnie</th>
                        <th>N° de police</th>
                        <th>Date de fin</th>
                        <th>Expiré depuis</th>
                        <th>Structure</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expiredInsurance as $i => $v)
                    @php $struct = $structureLookup[$v->structure_ci] ?? null; @endphp
                    <tr x-show="showRow('insurance', {{ $i }}, $el)" data-search="{{ $v->registration_number }} {{ $v->brand }} {{ $v->model }} {{ $v->structure_ci }} {{ $struct?->name }}" data-structure="{{ $v->structure_ci }}">
                        <td class="font-semibold"><a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '—' }}</a></td>
                        <td>{{ $v->brand }} {{ $v->model }}</td>
                        <td>{{ $v->insurance_company ?? '—' }}</td>
                        <td>{{ $v->policy_number ?? '—' }}</td>
                        <td><x-badge tone="danger">{{ $v->insurance_end_date?->format('d/m/Y') }}</x-badge></td>
                        <td>{{ $v->insurance_end_date?->diffForHumans() }}</td>
                        <td>
                            <div class="font-medium">{{ $v->structure_ci ?? '—' }}{{ filled($struct?->sigle) ? ' - ' . $struct->sigle : '' }}</div>
                            @if($struct && $struct->direction)<div class="text-[11px] text-slate-400">({{ $struct->direction }})</div>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                @if($expiredInsurance->count() > $perPage)
                    <x-slot name="footer">@include('reports._compliance_pager', ['tabKey' => 'insurance', 'total' => $expiredInsurance->count()])</x-slot>
                @endif
            </x-table>
        @else
            <x-empty-state title="Aucune assurance expirée" description="Tous les véhicules sont couverts." icon="checkmark-circle-02" />
        @endif
    </div>

    {{-- Contrôle technique expiré --}}
    <div x-show="activeTab === 'inspection'" x-cloak>
        @if($expiredInspection->count())
            <x-table>
                <thead>
                    <tr>
                        <th>Immatriculation</th>
                        <th>Marque / Modèle</th>
                        <th>Date du contrôle</th>
                        <th>Expiré depuis</th>
                        <th>Structure</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expiredInspection as $i => $v)
                    @php $struct = $structureLookup[$v->structure_ci] ?? null; @endphp
                    <tr x-show="showRow('inspection', {{ $i }}, $el)" data-search="{{ $v->registration_number }} {{ $v->brand }} {{ $v->model }} {{ $v->structure_ci }} {{ $struct?->name }}" data-structure="{{ $v->structure_ci }}">
                        <td class="font-semibold"><a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '—' }}</a></td>
                        <td>{{ $v->brand }} {{ $v->model }}</td>
                        <td><x-badge tone="danger">{{ $v->technical_inspection_date?->format('d/m/Y') }}</x-badge></td>
                        <td>{{ $v->technical_inspection_date?->diffForHumans() }}</td>
                        <td>
                            <div class="font-medium">{{ $v->structure_ci ?? '—' }}{{ filled($struct?->sigle) ? ' - ' . $struct->sigle : '' }}</div>
                            @if($struct && $struct->direction)<div class="text-[11px] text-slate-400">({{ $struct->direction }})</div>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                @if($expiredInspection->count() > $perPage)
                    <x-slot name="footer">@include('reports._compliance_pager', ['tabKey' => 'inspection', 'total' => $expiredInspection->count()])</x-slot>
                @endif
            </x-table>
        @else
            <x-empty-state title="Tous les contrôles techniques sont à jour" icon="checkmark-circle-02" />
        @endif
    </div>

    {{-- Sans immatriculation --}}
    <div x-show="activeTab === 'registration'" x-cloak>
        @if($noRegistration->count())
            <x-table>
                <thead>
                    <tr>
                        <th>Immat. provisoire</th>
                        <th>Marque / Modèle</th>
                        <th>Type</th>
                        <th>Structure</th>
                        <th>Statut véhicule</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($noRegistration as $i => $v)
                    @php $struct = $structureLookup[$v->structure_ci] ?? null; @endphp
                    <tr x-show="showRow('registration', {{ $i }}, $el)" data-search="{{ $v->temporary_registration }} {{ $v->chassis_number }} {{ $v->brand }} {{ $v->model }} {{ $v->structure_ci }} {{ $struct?->name }}" data-structure="{{ $v->structure_ci }}">
                        <td class="font-semibold"><a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->temporary_registration ?: $v->chassis_number ?: '—' }}</a></td>
                        <td>{{ $v->brand }} {{ $v->model }}</td>
                        <td>{{ $v->vehicle_type }}</td>
                        <td>
                            <div class="font-medium">{{ $v->structure_ci ?? '—' }}{{ filled($struct?->sigle) ? ' - ' . $struct->sigle : '' }}</div>
                            @if($struct && $struct->direction)<div class="text-[11px] text-slate-400">({{ $struct->direction }})</div>@endif
                        </td>
                        <td>@if($v->status)<x-badge>{{ ['En reparation' => 'En réparation', 'Annule' => 'Annulé'][$v->status] ?? $v->status }}</x-badge>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
                @if($noRegistration->count() > $perPage)
                    <x-slot name="footer">@include('reports._compliance_pager', ['tabKey' => 'registration', 'total' => $noRegistration->count()])</x-slot>
                @endif
            </x-table>
        @else
            <x-empty-state title="Tous les véhicules ont une immatriculation définitive" icon="checkmark-circle-02" />
        @endif
    </div>

    {{-- En service sans assurance --}}
    <div x-show="activeTab === 'noinsurance'" x-cloak>
        @if($noInsurance->count())
            <x-table>
                <thead>
                    <tr>
                        <th>Immatriculation</th>
                        <th>Marque / Modèle</th>
                        <th>Type</th>
                        <th>Statut véhicule</th>
                        <th>Structure</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($noInsurance as $i => $v)
                    @php $struct = $structureLookup[$v->structure_ci] ?? null; @endphp
                    <tr x-show="showRow('noinsurance', {{ $i }}, $el)" data-search="{{ $v->registration_number }} {{ $v->brand }} {{ $v->model }} {{ $v->structure_ci }} {{ $struct?->name }}" data-structure="{{ $v->structure_ci }}">
                        <td class="font-semibold"><a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '—' }}</a></td>
                        <td>{{ $v->brand }} {{ $v->model }}</td>
                        <td>{{ $v->vehicle_type }}</td>
                        <td>@if($v->status)<x-badge>{{ ['En reparation' => 'En réparation', 'Annule' => 'Annulé'][$v->status] ?? $v->status }}</x-badge>@endif</td>
                        <td>
                            <div class="font-medium">{{ $v->structure_ci ?? '—' }}{{ filled($struct?->sigle) ? ' - ' . $struct->sigle : '' }}</div>
                            @if($struct && $struct->direction)<div class="text-[11px] text-slate-400">({{ $struct->direction }})</div>@endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                @if($noInsurance->count() > $perPage)
                    <x-slot name="footer">@include('reports._compliance_pager', ['tabKey' => 'noinsurance', 'total' => $noInsurance->count()])</x-slot>
                @endif
            </x-table>
        @else
            <x-empty-state title="Tous les véhicules en service sont assurés" icon="checkmark-circle-02" />
        @endif
    </div>

    @if($totalAnomalies == 0)
        <x-alert type="success" title="Aucune anomalie de conformité détectée">Tous les véhicules validés sont conformes.</x-alert>
    @endif
</div>
@endsection
