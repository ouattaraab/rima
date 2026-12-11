@extends('layouts.app')

@section('title', 'Importer un programme')
@section('header', 'Importer un programme')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Importer un programme budgétaire" description="Charger le fichier Excel validé par la DBCG." :back="route('f01.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f01.template')">Télécharger le modèle</x-btn>
    </x-slot>
</x-page-header>

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('f01.import.preview') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <x-card title="Informations du programme">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="exercise_year" label="Exercice" type="number" :value="old('exercise_year', $suggestedYear)" min="2020" max="2100" required />
                <x-input name="budget_reference" label="Référence budget" :value="old('budget_reference')" />
                <x-input name="dg_decision_reference" label="Référence décision DG" :value="old('dg_decision_reference')" />
                <x-input name="dg_decision_date" label="Date décision DG" type="date" :value="old('dg_decision_date')" />
                <x-input name="notified_amount" label="Montant notifié (FCFA)" type="number" step="0.01" :value="old('notified_amount')" />
            </div>
        </x-card>

        <x-card title="Fichier à importer">
            <x-form-field label="Fichier Excel" for="file" required help="10 Mo maximum, .xlsx ou .xls. En-têtes en ligne 1, données à partir de la ligne 2.">
                <input type="file" name="file" id="file" accept=".xlsx,.xls" required
                       class="w-full text-[13px] text-slate-900 file:mr-3 file:py-1.5 file:px-4 file:border-0 file:text-[12px] file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
            </x-form-field>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f01.index')">Annuler</x-btn>
            <x-btn type="submit" icon="search-01">Analyser le fichier</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
