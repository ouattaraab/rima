@extends('layouts.app')

@section('title', 'Importer un programme')
@section('header', 'Importer un programme')

@section('content')
<x-page-header title="Importer un programme budgétaire" description="Charger un fichier Excel validé par DBCG." :back="route('f01.index')" />

<div class="mx-auto max-w-4xl">
    @if ($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 p-4 bg-[#ECFDF5]/60 border-l-4 border-[#2DB56B] text-[13px] text-slate-700 leading-relaxed">
        Le fichier Excel doit respecter le format défini (header ligne 1, données à partir de ligne 2).
        <a href="{{ route('f01.template') }}" class="text-[#009845] underline font-medium hover:text-[#2DB56B]">Télécharger le modèle</a>.
    </div>

    <form method="POST" action="{{ route('f01.import.preview') }}" enctype="multipart/form-data" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Métadonnées du programme</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Informations générales rattachées à l'import.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="exercise_year" label="Exercice" type="number" :value="old('exercise_year', $suggestedYear)" min="2020" max="2100" required />
                <x-input name="budget_reference" label="Référence budget" :value="old('budget_reference')" />
                <x-input name="dg_decision_reference" label="Référence décision DG" :value="old('dg_decision_reference')" />
                <x-input name="dg_decision_date" label="Date décision DG" type="date" :value="old('dg_decision_date')" />
                <x-input name="notified_amount" label="Montant notifié (FCFA)" type="number" step="0.01" :value="old('notified_amount')" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Fichier à importer</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">10 Mo max. Formats .xlsx ou .xls uniquement.</p>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Fichier Excel <span class="text-rose-500">*</span></label>
                <input type="file" name="file" accept=".xlsx,.xls" required
                       class="w-full text-[13px] text-slate-900 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-[13px] file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 file:cursor-pointer file:rounded-full">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f01.index')">Annuler</x-btn>
            <x-btn type="submit" icon="search-01">Analyser le fichier</x-btn>
        </div>
    </form>
</div>
@endsection
