@extends('layouts.app')

@section('title', 'Substituer ' . $model->code)
@section('header', 'Substituer ' . $model->code)

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Substituer ' . $model->code"
               :description="$model->brand . ' ' . $model->model . ' · ' . number_format($model->reference_price, 0, ',', ' ') . ' FCFA'"
               :back="route('f41.models.show', [$grid, $model])" />

<form method="POST" action="{{ route('f41.models.substitute', [$grid, $model]) }}" class="space-y-4" enctype="multipart/form-data">
    @csrf

    <x-alert type="warning">Le modèle actuel sera désactivé et le nouveau sera créé en brouillon. Le lien entre les deux est conservé.</x-alert>

    @include('f41.models._champs', ['source' => $model, 'obligatoire' => true, 'codeFige' => false, 'libelleCode' => 'Nouveau code', 'datePrix' => now()->toDateString()])

    <x-card title="Justification">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <x-textarea name="motif" label="Motif de la substitution" rows="3" :required="true" maxlength="500" />
            <x-form-field label="Justificatifs (fiche technique, offre ou pro forma)" :required="true"
                          help="Au moins un fichier : PDF, image, Word ou Excel, 10 Mo maximum chacun."
                          :error="$errors->first('attachments') ?: $errors->first('attachments.*')">
                <input type="file" name="attachments[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx" class="w-full text-[12px]">
            </x-form-field>
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f41.models.show', [$grid, $model])">Annuler</x-btn>
        <x-btn type="submit" icon="refresh">Substituer</x-btn>
    </div>
</form>
</div>
@endsection
