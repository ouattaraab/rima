@extends('layouts.app')

@section('title', 'Créer un programme budgétaire')
@section('header', 'Créer un programme budgétaire')

@section('content')
<x-page-header title="Créer un programme budgétaire" description="Initier un nouveau programme sans import de fichier." :back="route('f01.index')" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f01.store') }}" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Exercice & référence</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Identification du programme et référence de la décision DG.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="exercise_year" label="Exercice" type="number" :value="old('exercise_year', $suggestedYear)" min="2020" max="2100" required />
                <x-input name="budget_reference" label="Référence budget" :value="old('budget_reference')" />
                <x-input name="dg_decision_reference" label="Référence décision DG" :value="old('dg_decision_reference')" />
                <x-input name="dg_decision_date" label="Date décision DG" type="date" :value="old('dg_decision_date')" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Enveloppe budgétaire</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Montant notifié et date de validation.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="notified_amount" label="Montant notifié (FCFA)" type="number" step="0.01" :value="old('notified_amount')" />
                <x-input name="budget_validation_date" label="Date validation budget" type="date" :value="old('budget_validation_date')" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f01.index')">Annuler</x-btn>
            <x-btn type="submit">Créer le programme</x-btn>
        </div>
    </form>
</div>
@endsection
