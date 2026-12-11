@extends('layouts.app')

@section('title', 'Nouvelle version — ' . $value->code)
@section('header', 'Nouvelle version de ' . $value->code)

@section('content')
<div class="mx-auto max-w-5xl">
@php
    $typesValeur = ['text' => 'Texte', 'number' => 'Nombre', 'amount' => 'Montant', 'duration' => 'Durée', 'date' => 'Date', 'list' => 'Liste', 'boolean' => 'Oui / Non'];
    $sansCode = fn ($texte) => preg_replace('/^(CT|RG)-F\d+-\d+\s*:\s*/', '', $texte);
    $enJson = fn ($v) => $v === null ? '' : (is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE));
    $proprietaires = collect(['DLA','DBCG','DFC','DCGFL','DAS','ADMIN', $value->owner_metier])->filter()->unique();
    $finActuelle = $value->effective_to && $value->effective_to->gt(now()->addDay()) ? $value->effective_to->format('Y-m-d') : null;
@endphp

<x-page-header title="Nouvelle version"
               :description="$referential->code . ' · ' . $value->code . ' — ' . $value->label . ' (effet depuis le ' . $value->effective_from?->format('d/m/Y') . ')'"
               :back="route('f42.show', $referential)" />

<form method="POST" action="{{ route('f42.values.update', [$referential, $value]) }}" class="space-y-4">
    @csrf
    @method('PUT')

    @if($errors->any())
        <x-alert type="danger" title="Saisie à corriger">{{ $sansCode($errors->first()) }}</x-alert>
    @else
        <x-alert type="info">La version actuelle sera clôturée la veille de la nouvelle date d'effet.</x-alert>
    @endif

    <x-card title="Identification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-form-field label="Code de la valeur">
                <input type="text" value="{{ $value->code }}" disabled class="font-mono">
            </x-form-field>
            <x-input name="label" label="Libellé" :value="old('label', $value->label)" :required="true" maxlength="255" />
            <x-select name="owner_metier" label="Propriétaire métier" :required="true">
                <option value="">Choisir…</option>
                @foreach($proprietaires as $o)
                    <option value="{{ $o }}" @selected(old('owner_metier', $value->owner_metier) === $o)>{{ $o }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    <x-card title="Contenu">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <x-select name="value_type" label="Type de valeur" :required="true">
                @foreach(\App\Domain\Referential\Models\ReferentialValue::VALUE_TYPES as $vt)
                    <option value="{{ $vt }}" @selected(old('value_type', $value->value_type) === $vt)>{{ $typesValeur[$vt] ?? $vt }}</option>
                @endforeach
            </x-select>
            <x-input name="unit" label="Unité" :value="old('unit', $value->unit)" maxlength="30" />
            <x-textarea name="value_json" label="Valeur (JSON)" :value="old('value_json', $enJson($value->value_json))" rows="3" />
            <x-textarea name="scope_json" label="Portée (JSON)" :value="old('scope_json', $enJson($value->scope_json))" rows="3" help="Laisser vide pour une portée globale." />
        </div>
    </x-card>

    <x-card title="Prise d'effet et justification">
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
            <x-input name="effective_from" type="date" label="Nouvelle date d'effet" :value="old('effective_from', now()->addDay()->toDateString())" :required="true" min="{{ now()->toDateString() }}" />
            <x-input name="effective_to" type="date" label="Jusqu'au" :value="old('effective_to', $finActuelle)" />
            <x-input name="justificatif_path" label="Pièce justificative (lien)" maxlength="500" />
            <x-textarea name="motif" label="Motif" rows="2" :required="true" minlength="5" maxlength="500" class="md:col-span-2 xl:col-span-3" help="Expliquez la modification (5 caractères au minimum)." />
        </div>
    </x-card>

    <div class="flex justify-end gap-2">
        <x-btn variant="outline" :href="route('f42.show', $referential)">Annuler</x-btn>
        <x-btn type="submit">Créer la nouvelle version</x-btn>
    </div>
</form>
</div>
@endsection
