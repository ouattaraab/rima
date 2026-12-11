@extends('layouts.app')

@section('title', 'Modifier ' . $referential->code)
@section('header', 'Modifier le référentiel ' . $referential->code)

@section('content')
<div class="mx-auto max-w-5xl">
@php
    $noms = ['ORG' => 'Organisation', 'VEH' => 'Véhicules', 'STA' => 'Statuts', 'BUD' => 'Budget', 'PAR' => 'Partenaires', 'MOT' => 'Motifs', 'PRM' => 'Paramètres', 'RGL' => 'Règles'];
@endphp

<x-page-header :title="'Modifier ' . $referential->code"
               description="Le code et la famille sont fixes. Les valeurs se modifient depuis la fiche."
               :back="route('f42.show', $referential)" />

<form method="POST" action="{{ route('f42.update', $referential) }}" class="space-y-4">
    @csrf
    @method('PUT')

    <x-card title="Identification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-form-field label="Code">
                <input type="text" value="{{ $referential->code }}" disabled class="font-mono">
            </x-form-field>
            <x-form-field label="Famille">
                <input type="text" value="{{ $noms[$referential->family] ?? $referential->family }}" disabled>
            </x-form-field>
            <x-input name="label" label="Libellé" :value="old('label', $referential->label)" :required="true" maxlength="255" />
            <x-textarea name="description" label="Description" :value="old('description', $referential->description)" rows="3" class="md:col-span-2 xl:col-span-3" />
        </div>
    </x-card>

    <x-card title="Gouvernance">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-select name="owner_direction" label="Propriétaire métier">
                <option value="">Aucun</option>
                @foreach(['DBCG','DFC','DLA','DCGFL','DAS','DRH','PAIE','DTD'] as $d)
                    <option value="{{ $d }}" @selected(old('owner_direction', $referential->owner_direction) === $d)>{{ $d }}</option>
                @endforeach
            </x-select>
            <div class="self-end">
                {{-- Case décochée : on envoie 0 pour pouvoir désactiver. --}}
                <input type="hidden" name="is_active" value="0">
                <x-checkbox name="is_active" label="Référentiel actif" :checked="(bool) old('is_active', $referential->is_active)" />
            </div>
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f42.show', $referential)">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
