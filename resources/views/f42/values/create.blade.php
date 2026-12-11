@extends('layouts.app')

@section('title', 'Ajouter une valeur à ' . $referential->code)
@section('header', 'Ajouter une valeur à ' . $referential->code)

@section('content')
<div class="mx-auto max-w-5xl">
@php
    $typesValeur = ['text' => 'Texte', 'number' => 'Nombre', 'amount' => 'Montant', 'duration' => 'Durée', 'date' => 'Date', 'list' => 'Liste', 'boolean' => 'Oui / Non'];
    $sansCode = fn ($texte) => preg_replace('/^(CT|RG)-F\d+-\d+\s*:\s*/', '', $texte);
@endphp

<x-page-header title="Ajouter une valeur"
               :description="$referential->code . ' — ' . $referential->label"
               :back="route('f42.show', $referential)" />

<form method="POST" action="{{ route('f42.values.store', $referential) }}" class="space-y-4" enctype="multipart/form-data">
    @csrf

    @if($errors->any())
        <x-alert type="danger" title="Saisie à corriger">{{ $sansCode($errors->first()) }}</x-alert>
    @endif

    <x-card title="Identification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="code" label="Code de la valeur" :required="true" maxlength="100" />
            <x-input name="label" label="Libellé" :required="true" maxlength="255" />
            <x-select name="owner_metier" label="Propriétaire métier" :required="true">
                <option value="">Choisir…</option>
                @foreach(['DLA','DBCG','DFC','DCGFL','DAS','ADMIN'] as $o)
                    <option value="{{ $o }}" @selected(old('owner_metier') === $o)>{{ $o }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    <x-card title="Contenu">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <x-select name="value_type" label="Type de valeur" :required="true">
                @foreach(\App\Domain\Referential\Models\ReferentialValue::VALUE_TYPES as $vt)
                    <option value="{{ $vt }}" @selected(old('value_type') === $vt)>{{ $typesValeur[$vt] ?? $vt }}</option>
                @endforeach
            </x-select>
            <x-input name="unit" label="Unité" maxlength="30" placeholder="jours, FCFA, pct…" />
            <x-textarea name="value_json" label="Valeur (JSON)" rows="3" placeholder='{"number":60,"unit":"mois"}' />
            <x-textarea name="scope_json" label="Portée (JSON)" rows="3" placeholder='{"direction":"DBCG"}' help="Laisser vide pour une portée globale." />
        </div>
    </x-card>

    <x-card title="Prise d'effet et justification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="effective_from" type="date" label="À partir du" :value="old('effective_from', now()->toDateString())" :required="true" />
            <x-input name="effective_to" type="date" label="Jusqu'au" />
            <x-form-field label="Pièce justificative" help="Facultatif : PDF, image ou Office, 10 Mo maximum." :error="$errors->first('justificatif_file')">
                <input type="file" name="justificatif_file" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx" class="w-full text-[12px]">
            </x-form-field>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
            <x-textarea name="motif" label="Motif" rows="2" :required="true" minlength="5" maxlength="500" help="5 caractères au minimum." />
            <x-textarea name="retroactive_correction_motif" label="Motif de correction rétroactive" rows="2" minlength="10" maxlength="500" help="Obligatoire seulement si la date d'effet est passée." />
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f42.show', $referential)">Annuler</x-btn>
        <x-btn type="submit">Ajouter la valeur</x-btn>
    </div>
</form>
</div>
@endsection
