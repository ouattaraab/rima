@extends('layouts.app')

@section('title', 'Nouveau référentiel')
@section('header', 'Nouveau référentiel')

@section('content')
<div class="mx-auto max-w-5xl">
@php
    $noms = ['ORG' => 'Organisation', 'VEH' => 'Véhicules', 'STA' => 'Statuts', 'BUD' => 'Budget', 'PAR' => 'Partenaires', 'MOT' => 'Motifs', 'PRM' => 'Paramètres', 'RGL' => 'Règles'];
@endphp

<x-page-header title="Nouveau référentiel" description="Ajoutez une entrée au catalogue de référence." :back="route('f42.index')" />

<form method="POST" action="{{ route('f42.store') }}" class="space-y-4">
    @csrf

    <x-card title="Identification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="code" label="Code" :required="true" maxlength="50" placeholder="ex. PRM-45, VEH-11" help="Unique, non modifiable ensuite." />
            <x-select name="family" label="Famille" :required="true">
                @foreach($families as $f)
                    <option value="{{ $f }}" @selected(old('family') === $f)>{{ $noms[$f] ?? $f }} ({{ $f }})</option>
                @endforeach
            </x-select>
            <x-input name="label" label="Libellé" :required="true" maxlength="255" />
            <x-textarea name="description" label="Description" rows="3" class="md:col-span-2 xl:col-span-3" />
        </div>
    </x-card>

    <x-card title="Gouvernance">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-select name="owner_direction" label="Propriétaire métier">
                <option value="">Aucun</option>
                @foreach(['DBCG','DFC','DLA','DCGFL','DAS','DRH','PAIE','DTD'] as $d)
                    <option value="{{ $d }}" @selected(old('owner_direction') === $d)>{{ $d }}</option>
                @endforeach
            </x-select>
            <x-checkbox name="is_system" label="Référentiel système" help="Non modifiable par l'administrateur fonctionnel." class="self-end" />
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f42.index')">Annuler</x-btn>
        <x-btn type="submit">Créer le référentiel</x-btn>
    </div>
</form>
</div>
@endsection
