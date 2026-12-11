@extends('layouts.app')

@section('title', 'Nouvelle version de grille')
@section('header', 'Nouvelle version de grille')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Nouvelle version de grille"
               description="Créez une version pour y ajouter ou substituer des modèles de référence."
               :back="route('f41.index')" />

<form method="POST" action="{{ route('f41.store') }}" class="space-y-4">
    @csrf

    <x-card title="Identification">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <x-input name="version" label="Version" :required="true" maxlength="20" placeholder="ex. v2026.1" />
            <x-input name="effective_from" type="date" label="Date d'effet" />
            <x-textarea name="notes" label="Notes" rows="3" class="md:col-span-2" />
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f41.index')">Annuler</x-btn>
        <x-btn type="submit">Créer la grille</x-btn>
    </div>
</form>
</div>
@endsection
