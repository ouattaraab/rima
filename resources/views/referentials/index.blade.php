@extends('layouts.app')

@section('title', 'Données de référence')
@section('header', 'Données de référence')

@section('content')
<x-page-header title="Données de référence" :description="$totalItems . ' enregistrements au total.'" />

@php
    $groupes = [
        'Identification du véhicule' => [
            'referentials.brands' => ['Marques', 'tag-01'],
            'referentials.models' => ['Modèles', 'truck'],
            'referentials.vehicle-types' => ['Types de véhicule', 'truck'],
            'referentials.vehicle-categories' => ['Catégories', 'folder-01'],
            'referentials.colors' => ['Couleurs', 'droplet'],
        ],
        'Technique et usage' => [
            'referentials.fuel-types' => ['Carburants', 'gas-pipe'],
            'referentials.transmissions' => ['Transmissions', 'settings-02'],
            'referentials.vehicle-statuses' => ['Statuts véhicule', 'flag-01'],
        ],
        'Organisation' => [
            'referentials.structures' => ['Structures', 'building-03'],
        ],
        'Finance et contrats' => [
            'referentials.insurances' => ['Assurances', 'shield-user'],
            'referentials.contract-types' => ['Types de contrat', 'file-01'],
            'referentials.banks' => ['Banques', 'wallet-01'],
        ],
    ];
    $compteurs = collect($referentials)->pluck('count', 'route');
@endphp

<div class="space-y-4">
    @foreach($groupes as $groupe => $entrees)
        <section>
            <h3 class="text-micro font-semibold text-slate-500 mb-2">{{ $groupe }}</h3>
            <x-stat-grid :cols="4">
                @foreach($entrees as $route => [$libelle, $icone])
                    <x-kpi :label="$libelle" :value="$compteurs[$route] ?? 0" :icon="$icone" :href="route($route)" />
                @endforeach
            </x-stat-grid>
        </section>
    @endforeach
</div>
@endsection
