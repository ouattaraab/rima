@extends('layouts.app')

@section('title', 'Référentiels')
@section('header', 'Référentiels versionnés')

@section('content')
<div>
    @php
        $familyMeta = [
            'ORG' => ['label' => 'Organisation', 'description' => 'Structures, directions, entités',    'icon' => 'building-03',    'tone' => 'brand'],
            'VEH' => ['label' => 'Véhicules',    'description' => 'Catégories, natures, usages',        'icon' => 'truck',          'tone' => 'brand'],
            'STA' => ['label' => 'Statuts',      'description' => 'États du cycle de vie',              'icon' => 'tick-02',        'tone' => 'info'],
            'BUD' => ['label' => 'Budget',       'description' => 'Rubriques, enveloppes, trimestres',  'icon' => 'wallet-01',      'tone' => 'warning'],
            'PAR' => ['label' => 'Partenaires',  'description' => 'Fournisseurs, banques',              'icon' => 'user-group',     'tone' => 'info'],
            'MOT' => ['label' => 'Motifs',       'description' => 'Motifs de refus, d\'ajustement',     'icon' => 'alert-02',       'tone' => 'warning'],
            'PRM' => ['label' => 'Paramètres',   'description' => 'Paramètres de gestion (PRM-01..44)', 'icon' => 'settings-02',    'tone' => 'purple'],
            'RGL' => ['label' => 'Règles',       'description' => 'Règles métier paramétrables',        'icon' => 'justice-scale-01', 'tone' => 'purple'],
        ];
    @endphp

    <x-page-header title="Référentiels versionnés"
                   description="Catalogue des données de référence utilisées par les modules d'incorporation.">
        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('f42.reports.catalog') }}" class="rounded-full border border-slate-200 text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">§Catalogue</a>
                <a href="{{ route('f42.reports.in_force') }}" class="rounded-full border border-slate-200 text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">§En vigueur</a>
                <a href="{{ route('f42.reports.history') }}" class="rounded-full border border-slate-200 text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">§Historique</a>
                <a href="{{ route('f42.reports.scheduled_ending') }}" class="rounded-full border border-slate-200 text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">§Programmées</a>
                <a href="{{ route('f42.reports.journal') }}" class="rounded-full border border-slate-200 text-[12px] text-slate-700 px-3 py-1.5 hover:bg-slate-50">§Journal</a>
                @can('referential.manage')
                    <a href="{{ route('f42.import.form') }}" class="rounded-full border border-indigo-200 bg-indigo-50 text-[12px] text-indigo-700 px-3 py-1.5 hover:bg-indigo-100">Import CSV</a>
                    <x-btn icon="plus-sign" :href="route('f42.create')">Nouveau référentiel</x-btn>
                @endcan
            </div>
        </x-slot>
    </x-page-header>

    {{-- Mode TUILES : accueil sans filtre ni recherche --}}
    @if(!$family && !$search)

        {{-- Recherche + lien "tout voir en liste" --}}
        <form method="GET" action="{{ route('f42.index') }}" class="pb-4 mb-6 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-3">
                <x-search name="q" placeholder="Rechercher par code ou libellé..." class="flex-1 min-w-0" />
                <x-btn type="submit" icon="search-01">Rechercher</x-btn>
                <a href="{{ route('f42.index', ['family' => 'ORG']) }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Voir tous les référentiels</a>
            </div>
        </form>

        <x-section-title title="Choisissez une famille" />
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mb-8">
            @foreach($families as $f)
                @php $meta = $familyMeta[$f] ?? ['label' => $f, 'description' => '', 'icon' => 'folder-01', 'tone' => 'brand']; @endphp
                <x-card-tile :href="route('f42.index', ['family' => $f])"
                             :title="$meta['label']"
                             :description="$meta['description']"
                             :count="$counts[$f] ?? 0"
                             :tone="$meta['tone']" />
            @endforeach
        </div>

    {{-- Mode LISTE : avec filtre famille ou recherche --}}
    @else

        {{-- Tabs familles --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 mb-5">
            <a href="{{ route('f42.index') }}"
               class="inline-flex items-center gap-2 px-3 py-1.5 text-[12px] font-medium rounded-full border {{ !$family ? 'bg-[#2DB56B] text-white border-[#2DB56B]' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50' }}">
                <x-icon name="arrow-left-01" size="xs" /> Retour aux familles
            </a>
            @foreach($families as $f)
                <a href="{{ route('f42.index', ['family' => $f]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[12px] font-medium rounded-full border {{ $family === $f ? 'bg-[#2DB56B] text-white border-[#2DB56B]' : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50' }}">
                    {{ $familyMeta[$f]['label'] ?? $f }}
                    <span class="opacity-70">{{ $counts[$f] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        {{-- Recherche --}}
        <form method="GET" action="{{ route('f42.index') }}" class="pb-4 mb-5 border-b border-slate-100">
            @if($family)<input type="hidden" name="family" value="{{ $family }}">@endif
            <div class="flex flex-wrap items-center gap-3">
                <x-search name="q" :value="$search" placeholder="Rechercher par code ou libellé..." class="flex-1 min-w-0" />
                <x-btn type="submit">Rechercher</x-btn>
                @if($search)
                    <a href="{{ route('f42.index', ['family' => $family]) }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Effacer la recherche</a>
                @endif
            </div>
        </form>

        {{-- Table --}}
        <x-table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Famille</th>
                    <th>Libellé</th>
                    <th>Propriétaire</th>
                    <th>Type</th>
                    <th>Statut</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referentials as $r)
                <tr>
                    <td class="font-mono font-semibold text-slate-900 whitespace-nowrap">{{ $r->code }}</td>
                    <td><x-badge tone="neutral">{{ $r->family }}</x-badge></td>
                    <td>{{ $r->label }}</td>
                    <td class="text-slate-500">{{ $r->owner_direction ?? '—' }}</td>
                    <td>
                        @if($r->is_system)
                            <span class="text-slate-500">Système</span>
                        @else
                            <span class="text-slate-700">Métier</span>
                        @endif
                    </td>
                    <td>
                        @if($r->is_active)
                            <x-badge tone="success">Actif</x-badge>
                        @else
                            <x-badge tone="neutral">Inactif</x-badge>
                        @endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('f42.show', $r) }}" class="text-[12px] font-semibold text-[#2DB56B] hover:underline">Voir</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="!p-0">
                        <x-empty-state title="Aucun référentiel trouvé"
                                       description="Changez de famille ou modifiez votre recherche."
                                       icon="database-sync" />
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($referentials->hasPages())
            <x-slot name="footer">
                {{ $referentials->withQueryString()->links() }}
            </x-slot>
            @endif
        </x-table>

    @endif
</div>
@endsection
