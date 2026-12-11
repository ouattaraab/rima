@extends('layouts.app')

@section('title', 'Modifier ' . $model->code)
@section('header', 'Modifier le modèle ' . $model->code)

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Modifier ' . $model->code"
               :description="$model->brand . ' ' . $model->model . ' · chaque modification est conservée dans l\'historique.'"
               :back="route('f41.models.show', [$grid, $model])" />

<form method="POST" action="{{ route('f41.models.update', [$grid, $model]) }}" class="space-y-4">
    @csrf
    @method('PUT')

    @include('f41.models._champs', ['source' => $model, 'obligatoire' => false, 'codeFige' => true, 'datePrix' => optional($model->price_date)->format('Y-m-d')])

    <x-card title="Traçabilité">
        <x-textarea name="motif" label="Motif de la modification" rows="2" :required="true" maxlength="500" />
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f41.models.show', [$grid, $model])">Annuler</x-btn>
        <x-btn type="submit">Enregistrer</x-btn>
    </div>
</form>
</div>
@endsection
