@extends('layouts.app')

@section('title', "Modifier programme {$program->exercise_year}")
@section('header', "Modifier programme {$program->exercise_year}")

@section('content')
<x-page-header title="Modifier programme {{ $program->exercise_year }}" description="Modification du cartouche. Autorisee uniquement en statut brouillon (RG-F01-08)." :back="route('f01.show', $program)" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f01.update', $program) }}" class="space-y-0">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Exercice &amp; reference</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Identification du programme et reference de la decision DG.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="exercise_year" label="Exercice" type="number" :value="old('exercise_year', $program->exercise_year)" min="2020" max="2100" required />
                <x-input name="budget_reference" label="Reference budget" :value="old('budget_reference', $program->budget_reference)" />
                <x-input name="dg_decision_reference" label="Reference decision DG" :value="old('dg_decision_reference', $program->dg_decision_reference)" />
                <x-input name="dg_decision_date" label="Date decision DG" type="date" :value="old('dg_decision_date', optional($program->dg_decision_date)->format('Y-m-d'))" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Enveloppe budgetaire</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Montant notifie et date de validation du budget.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="notified_amount" label="Montant notifie (FCFA)" type="number" step="0.01" :value="old('notified_amount', $program->notified_amount)" />
                <x-input name="budget_validation_date" label="Date validation budget" type="date" :value="old('budget_validation_date', optional($program->budget_validation_date)->format('Y-m-d'))" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit">Enregistrer</x-btn>
        </div>
    </form>
</div>
@endsection
