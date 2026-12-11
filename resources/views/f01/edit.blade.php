@extends('layouts.app')

@section('title', "Modifier programme {$program->exercise_year}")
@section('header', "Modifier programme {$program->exercise_year}")

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header :title="'Modifier le programme ' . $program->exercise_year" description="Possible uniquement tant que le programme est en brouillon." :back="route('f01.show', $program)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('f01.update', $program) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <x-card title="Exercice et référence">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="exercise_year" label="Exercice" type="number" :value="old('exercise_year', $program->exercise_year)" min="2020" max="2100" required />
                <x-input name="budget_reference" label="Référence budget" :value="old('budget_reference', $program->budget_reference)" />
                <x-input name="dg_decision_reference" label="Référence décision DG" :value="old('dg_decision_reference', $program->dg_decision_reference)" />
                <x-input name="dg_decision_date" label="Date décision DG" type="date" :value="old('dg_decision_date', optional($program->dg_decision_date)->format('Y-m-d'))" />
            </div>
        </x-card>

        <x-card title="Enveloppe budgétaire">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="notified_amount" label="Montant notifié (FCFA)" type="number" step="0.01" :value="old('notified_amount', $program->notified_amount)" />
                <x-input name="budget_validation_date" label="Date de validation du budget" type="date" :value="old('budget_validation_date', optional($program->budget_validation_date)->format('Y-m-d'))" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
