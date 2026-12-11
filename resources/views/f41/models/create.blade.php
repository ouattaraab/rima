@extends('layouts.app')

@section('title', 'Nouveau modèle — ' . $grid->version)
@section('header', 'Nouveau modèle dans ' . $grid->version)

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Nouveau modèle"
               :description="'Ajout dans la grille ' . $grid->version"
               :back="route('f41.show', $grid)" />

<form method="POST" action="{{ route('f41.models.store', $grid) }}" class="space-y-4">
    @csrf

    @include('f41.models._champs', ['source' => null, 'obligatoire' => true, 'codeFige' => false, 'datePrix' => null])

    <x-card title="Traçabilité">
        <x-textarea name="motif" label="Motif ou note de création" rows="2" maxlength="500" />
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f41.show', $grid)">Annuler</x-btn>
        <x-btn type="submit">Créer le modèle</x-btn>
    </div>
</form>
</div>
@endsection
