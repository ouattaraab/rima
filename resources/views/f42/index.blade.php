@extends('layouts.app')

@section('title', 'Référentiels')
@section('header', 'Référentiels versionnés')

@section('content')
@php
    $familyMeta = [
        'ORG' => ['Organisation', 'Structures, directions, entités', 'building-03'],
        'VEH' => ['Véhicules', 'Catégories, natures, usages', 'truck'],
        'STA' => ['Statuts', 'États du cycle de vie', 'tick-02'],
        'BUD' => ['Budget', 'Rubriques, enveloppes, trimestres', 'wallet-01'],
        'PAR' => ['Partenaires', 'Fournisseurs, banques', 'user-group'],
        'MOT' => ['Motifs', 'Motifs de refus, d\'ajustement', 'alert-02'],
        'PRM' => ['Paramètres', 'Paramètres de gestion', 'settings-02'],
        'RGL' => ['Règles', 'Règles métier paramétrables', 'justice-scale-01'],
    ];
    $tout = request()->boolean('all');
    $liste = $family || $search || $tout;
    $contexte = $family ? ['family' => $family] : ($tout ? ['all' => 1] : []);
    $pilule = 'h-8 inline-flex items-center gap-1.5 rounded-full px-3 text-[12px] font-semibold border';
    $pilOn = 'bg-[#ECFDF5] border-[#2DB56B] text-[#007A38]';
    $pilOff = 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50';
@endphp

<x-page-header title="Référentiels" description="Données de référence utilisées par les modules d'incorporation.">
    @can('referential.manage')
    <x-slot name="actions">
        <x-btn variant="secondary" icon="upload-02" :href="route('f42.import.form')">Importer un CSV</x-btn>
        <x-btn icon="plus-sign" :href="route('f42.create')">Nouveau référentiel</x-btn>
    </x-slot>
    @endcan
</x-page-header>

@include('f42.partials.nav')

@if($liste)
    <div class="flex flex-wrap items-center gap-1.5 mb-3">
        <a href="{{ route('f42.index') }}" class="{{ $pilule }} {{ $pilOff }}">
            <x-icon name="arrow-left-01" size="xs" /> Familles
        </a>
        <a href="{{ route('f42.index', ['all' => 1]) }}" class="{{ $pilule }} {{ !$family ? $pilOn : $pilOff }}">Toutes</a>
        @foreach($families as $f)
            <a href="{{ route('f42.index', ['family' => $f]) }}" class="{{ $pilule }} {{ $family === $f ? $pilOn : $pilOff }}">
                {{ $familyMeta[$f][0] ?? $f }} <span class="text-slate-400">{{ $counts[$f] ?? 0 }}</span>
            </a>
        @endforeach
    </div>
@endif

<x-filters :action="route('f42.index', $contexte)" search="q" searchPlaceholder="Rechercher par code ou libellé…">
    @foreach($contexte as $cle => $valeur)
        <input type="hidden" name="{{ $cle }}" value="{{ $valeur }}">
    @endforeach
</x-filters>

@if(!$liste)
    <x-stat-grid :cols="4">
        @foreach($families as $f)
            @php [$nom, $description, $icone] = $familyMeta[$f] ?? [$f, null, 'folder-01']; @endphp
            <x-kpi :label="$nom" :value="$counts[$f] ?? 0" :hint="$description" :icon="$icone" :href="route('f42.index', ['family' => $f])" />
        @endforeach
    </x-stat-grid>
    <div class="mt-3">
        <x-btn size="sm" variant="ghost" icon="view" :href="route('f42.index', ['all' => 1])">Voir tous les référentiels</x-btn>
    </div>
@elseif($referentials->isEmpty())
    <x-empty-state title="Aucun référentiel trouvé" description="Changez de famille ou modifiez votre recherche." icon="database" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Libellé</th>
                <th>Famille</th>
                <th>Propriétaire</th>
                <th>Type</th>
                <th>Statut</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($referentials as $r)
                <tr>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $r->code }}</td>
                    <td>{{ $r->label }}</td>
                    <td>{{ $familyMeta[$r->family][0] ?? $r->family }}</td>
                    <td>{{ $r->owner_direction ?? '—' }}</td>
                    <td>{{ $r->is_system ? 'Système' : 'Métier' }}</td>
                    <td><x-badge :tone="$r->is_active ? 'success' : 'neutral'">{{ $r->is_active ? 'Actif' : 'Inactif' }}</x-badge></td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f42.show', $r)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if($referentials->hasPages())
            <x-slot name="footer">{{ $referentials->withQueryString()->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
