@extends('layouts.app')

@section('title', 'Rapport de conformité')
@section('header', 'Rapport de conformité')

@section('content')
@php
    $tabs = [
        'insurance' => ['label' => 'Assurances expirées', 'count' => $expiredInsurance->count()],
        'inspection' => ['label' => 'Contrôle technique expiré', 'count' => $expiredInspection->count()],
        'registration' => ['label' => 'Sans immatriculation', 'count' => $noRegistration->count()],
        'noinsurance' => ['label' => 'En service sans assurance', 'count' => $noInsurance->count()],
    ];
    $totalAnomalies = collect($tabs)->sum('count');
    $firstActive = collect($tabs)->search(fn($t) => $t['count'] > 0);
    if ($firstActive === false) $firstActive = 'insurance';
    $perPage = 15;
@endphp

<div class="space-y-5" x-data="{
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

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <p class="text-[13px] font-semibold uppercase tracking-wide text-slate-900">Conformité réglementaire</p>
        <a href="{{ route('reports.compliance.export') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white text-slate-900 text-[13px] px-4 h-10 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            Exporter Excel
        </a>
    </div>

    {{-- Summary cards (cliquables = tabs) --}}
    <div class="grid grid-cols-2 gap-0 lg:grid-cols-4">
        @foreach($tabs as $key => $tab)
        <button
            type="button"
            x-on:click="activeTab = '{{ $key }}'; pages['{{ $key }}'] = 1"
            :class="activeTab === '{{ $key }}'
                ? 'border-b-[3px] border-b-[#2DB56B]'
                : 'border-b-[3px] border-b-transparent hover:bg-slate-50/50'"
            :style="activeTab === '{{ $key }}' ? 'background-color: #e6f7ed' : ''"
            class="p-5 text-left transition-all cursor-pointer relative group {{ !$loop->first ? 'border-l border-dashed border-slate-200' : '' }}"
        >
            <p
                class="text-3xl font-bold transition-colors"
                :class="activeTab === '{{ $key }}'
                    ? 'text-[#2DB56B]'
                    : '{{ $tab['count'] > 0 ? 'text-red-600' : 'text-slate-900' }}'"
            >{{ $tab['count'] }}</p>
            <p
                class="mt-1 text-[11px] font-medium uppercase tracking-wide transition-colors"
                :class="activeTab === '{{ $key }}' ? 'text-[#2DB56B]' : 'text-slate-400'"
            >{{ $tab['label'] }}</p>
            <p
                class="mt-1.5 text-[10px] font-medium transition-all"
                :class="activeTab === '{{ $key }}'
                    ? 'text-[#2DB56B]'
                    : 'text-slate-400'"
            >
                <span x-show="activeTab === '{{ $key }}'" class="flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3"/></svg>
                    Detail ci-dessous
                </span>
                <span x-show="activeTab !== '{{ $key }}'" class="flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.042 21.672L13.684 16.6m0 0l-2.51 2.225.569-9.47 5.227 7.917-3.286-.672zM12 2.25V4.5m5.834.166l-1.591 1.591M20.25 10.5H18M7.757 14.743l-1.59 1.59M6 10.5H3.75m4.007-4.243l-1.59-1.59"/></svg>
                    Cliquez pour voir
                </span>
            </p>
        </button>
        @endforeach
    </div>


    {{-- Barre de recherche + filtre structure --}}
    <div class="border-t border-dashed border-slate-200 pt-4 pb-2">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[250px]">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                </div>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Rechercher par immatriculation, marque..."
                    class="filter-input block w-full"
                    style="padding-left: 2.75rem;"
                >
                <button
                    x-show="search.length > 0"
                    x-on:click="search = ''"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="w-64">
                <select x-model="structureFilter" class="filter-input block w-full">
                    <option value="">Toutes les structures</option>
                    @foreach(\App\Models\Structure::where('is_active', true)->orderBy('code')->get() as $struct)
                        <option value="{{ $struct->code }}">{{ $struct->code }} - {{ $struct->name }}</option>
                    @endforeach
                </select>
            </div>
            <button
                x-show="search.length > 0 || structureFilter"
                x-on:click="search = ''; structureFilter = ''"
                class="text-[12px] text-slate-500 hover:text-slate-900 underline transition-colors"
            >Reinitialiser</button>
        </div>
    </div>
    {{-- Tab: Assurances expirées --}}
    <div x-show="activeTab === 'insurance'" x-cloak>
        @if($expiredInsurance->count())
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Immatriculation</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Marque / Modèle</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Compagnie</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">N° Police</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Date fin</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Expiré depuis</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Structure</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($expiredInsurance as $i => $v)
                    <tr x-ref="row_ins_{{ $i }}" x-show="showRow('insurance', {{ $i }}, $refs['row_ins_{{ $i }}'])" data-search="{{ ($v->registration_number ?? '') . ' ' . ($v->brand ?? '') . ' ' . ($v->model ?? '') . ' ' . ($v->insurance_company ?? '') . ' ' . ($v->structure_ci ?? '') . ' ' . (isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] . ' ' . $structureLookup[$v->structure_ci]['direction'] : '') }}" data-structure="{{ $v->structure_ci ?? '' }}" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5 text-[13px] font-medium text-slate-900">
                            <a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '-' }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->brand }} {{ $v->model }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->insurance_company ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->policy_number ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-red-600 font-medium border-l border-slate-100">{{ $v->insurance_end_date?->format('d/m/Y') }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->insurance_end_date?->diffForHumans() }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-700 border-l border-slate-100"><div class="font-medium">{{ isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] : ($v->structure_ci ?? '-') }}</div>@if(isset($structureLookup[$v->structure_ci]) && $structureLookup[$v->structure_ci]['direction'])<div class="text-[11px] text-slate-400">({{ $structureLookup[$v->structure_ci]['direction'] }})</div>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($expiredInsurance->count() > $perPage)
        @include('reports._compliance_pager', ['tabKey' => 'insurance', 'total' => $expiredInsurance->count()])
        @endif
        @else
        <div class="px-5 py-16 text-center">
            <p class="text-[13px] text-slate-400">Aucune assurance expirée</p>
            <p class="text-[11px] text-slate-300 mt-1">Tous les véhicules sont couverts</p>
        </div>
        @endif
    </div>

    {{-- Tab: Contrôle technique expiré --}}
    <div x-show="activeTab === 'inspection'" x-cloak>
        @if($expiredInspection->count())
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Immatriculation</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Marque / Modèle</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Date contrôle</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Expiré depuis</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Structure</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($expiredInspection as $i => $v)
                    <tr x-ref="row_insp_{{ $i }}" x-show="showRow('inspection', {{ $i }}, $refs['row_insp_{{ $i }}'])" data-search="{{ ($v->registration_number ?? '') . ' ' . ($v->brand ?? '') . ' ' . ($v->model ?? '') . ' ' . ($v->structure_ci ?? '') . ' ' . (isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] . ' ' . $structureLookup[$v->structure_ci]['direction'] : '') }}" data-structure="{{ $v->structure_ci ?? '' }}" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5 text-[13px] font-medium text-slate-900">
                            <a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '-' }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->brand }} {{ $v->model }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-red-600 font-medium border-l border-slate-100">{{ $v->technical_inspection_date?->format('d/m/Y') }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->technical_inspection_date?->diffForHumans() }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-700 border-l border-slate-100"><div class="font-medium">{{ isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] : ($v->structure_ci ?? '-') }}</div>@if(isset($structureLookup[$v->structure_ci]) && $structureLookup[$v->structure_ci]['direction'])<div class="text-[11px] text-slate-400">({{ $structureLookup[$v->structure_ci]['direction'] }})</div>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($expiredInspection->count() > $perPage)
        @include('reports._compliance_pager', ['tabKey' => 'inspection', 'total' => $expiredInspection->count()])
        @endif
        @else
        <div class="px-5 py-16 text-center">
            <p class="text-[13px] text-slate-400">Tous les contrôles techniques sont à jour</p>
        </div>
        @endif
    </div>

    {{-- Tab: Sans immatriculation --}}
    <div x-show="activeTab === 'registration'" x-cloak>
        @if($noRegistration->count())
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Immat. provisoire</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Marque / Modèle</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Type</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Structure</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($noRegistration as $i => $v)
                    <tr x-ref="row_reg_{{ $i }}" x-show="showRow('registration', {{ $i }}, $refs['row_reg_{{ $i }}'])" data-search="{{ ($v->registration_number ?? '') . ' ' . ($v->brand ?? '') . ' ' . ($v->model ?? '') . ' ' . ($v->structure_ci ?? '') . ' ' . (isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] . ' ' . $structureLookup[$v->structure_ci]['direction'] : '') }}" data-structure="{{ $v->structure_ci ?? '' }}" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5 text-[13px] font-medium text-slate-900">
                            <a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->temporary_registration ?: $v->chassis_number ?: '-' }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->brand }} {{ $v->model }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->vehicle_type }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-700 border-l border-slate-100"><div class="font-medium">{{ isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] : ($v->structure_ci ?? '-') }}</div>@if(isset($structureLookup[$v->structure_ci]) && $structureLookup[$v->structure_ci]['direction'])<div class="text-[11px] text-slate-400">({{ $structureLookup[$v->structure_ci]['direction'] }})</div>@endif</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->status }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($noRegistration->count() > $perPage)
        @include('reports._compliance_pager', ['tabKey' => 'registration', 'total' => $noRegistration->count()])
        @endif
        @else
        <div class="px-5 py-16 text-center">
            <p class="text-[13px] text-slate-400">Tous les véhicules ont une immatriculation définitive</p>
        </div>
        @endif
    </div>

    {{-- Tab: En service sans assurance --}}
    <div x-show="activeTab === 'noinsurance'" x-cloak>
        @if($noInsurance->count())
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide">Immatriculation</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Marque / Modèle</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Type</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut véhicule</th>
                        <th class="text-left px-5 py-3 text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Structure</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($noInsurance as $i => $v)
                    <tr x-ref="row_noi_{{ $i }}" x-show="showRow('noinsurance', {{ $i }}, $refs['row_noi_{{ $i }}'])" data-search="{{ ($v->registration_number ?? '') . ' ' . ($v->brand ?? '') . ' ' . ($v->model ?? '') . ' ' . ($v->structure_ci ?? '') . ' ' . (isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] . ' ' . $structureLookup[$v->structure_ci]['direction'] : '') }}" data-structure="{{ $v->structure_ci ?? '' }}" class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-5 py-3.5 text-[13px] font-medium text-slate-900">
                            <a href="{{ route('vehicles.show', $v) }}" class="underline">{{ $v->registration_number ?: $v->temporary_registration ?: '-' }}</a>
                        </td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->brand }} {{ $v->model }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->vehicle_type }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-500 border-l border-slate-100">{{ $v->status }}</td>
                        <td class="px-5 py-3.5 text-[13px] text-slate-700 border-l border-slate-100"><div class="font-medium">{{ isset($structureLookup[$v->structure_ci]) ? $structureLookup[$v->structure_ci]['label'] : ($v->structure_ci ?? '-') }}</div>@if(isset($structureLookup[$v->structure_ci]) && $structureLookup[$v->structure_ci]['direction'])<div class="text-[11px] text-slate-400">({{ $structureLookup[$v->structure_ci]['direction'] }})</div>@endif</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($noInsurance->count() > $perPage)
        @include('reports._compliance_pager', ['tabKey' => 'noinsurance', 'total' => $noInsurance->count()])
        @endif
        @else
        <div class="px-5 py-16 text-center">
            <p class="text-[13px] text-slate-400">Tous les véhicules en service sont assurés</p>
        </div>
        @endif
    </div>

    {{-- All clear --}}
    @if($totalAnomalies == 0)
    <div class="px-5 py-16 text-center border-t border-dashed border-slate-200">
        <p class="text-[13px] text-slate-400">Aucune anomalie de conformité détectée</p>
        <p class="text-[11px] text-slate-300 mt-1">Tous les véhicules sont conformes</p>
    </div>
    @endif
</div>
@endsection
