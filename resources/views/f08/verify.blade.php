@extends('layouts.app')
@section('title', 'Vérification DBCG')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Vérification DBCG — {{ $registration->number }}" description="CT-F08-04 : comparer carte grise au châssis, code équipement et numéro d'immobilisation." :back="route('f08.show', $registration)" />

<div class="mb-6 border-l-4 border-sky-500 bg-sky-50 px-4 py-3 text-[13px] text-sky-700">
    <strong>CT-F08-04</strong> : le validateur DBCG doit confirmer les 3 rapprochements avant que l'immatriculation ne passe en "Vérifiée" (RG-F08-04 : notification DAS/DBCG/DFC/DLA).
</div>

@if($errors->any())
<div class="mb-5 border-l-4 border-rose-500 bg-rose-50 px-4 py-3">
    <ul class="list-disc pl-5 text-[12px] space-y-1 text-rose-700">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<div class="mx-auto max-w-3xl space-y-6">
    <div class="p-6 bg-white rounded border border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900 mb-4">Éléments PRIMA (source de vérité)</p>
        <dl class="text-[13px] space-y-3">
            <div class="flex justify-between items-center"><dt class="text-slate-500">Plaque définitive déclarée</dt><dd class="font-mono text-lg text-slate-900">{{ $registration->number }}</dd></div>
            <div class="flex justify-between items-center"><dt class="text-slate-500">Châssis PRIMA</dt><dd class="font-mono text-lg text-slate-900">{{ $registration->vehicle?->chassis_number ?? '?' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Date carte grise</dt><dd class="text-slate-900">{{ $registration->issue_date?->format('d/m/Y') }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-slate-500">Pose plaques</dt><dd class="text-slate-900">{{ $registration->posted_date?->format('d/m/Y') ?: '—' }}</dd></div>
            @if($registration->document_path)
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Carte grise</dt><dd><a href="{{ asset('storage/' . $registration->document_path) }}" target="_blank" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline inline-flex items-center gap-1">Télécharger</a></dd></div>
            @endif
        </dl>

        @if($registration->workflow_status === 'rejected_by_dbcg')
        <div class="mt-4 border-l-4 border-rose-500 bg-rose-50 px-4 py-3 text-[13px] text-rose-700">
            ⚠ Précédent rejet DBCG : {{ $registration->rejection_reason }}
        </div>
        @endif
    </div>

    <form action="{{ route('f08.verify', $registration) }}" method="POST" class="p-6 space-y-5 bg-white rounded border border-slate-200">
        @csrf
        @method('PUT')

        <p class="text-[13px] font-semibold text-slate-900">CT-F08-04 — Rapprochement en 3 points</p>

        <div class="grid gap-4 md:grid-cols-3">
            <label class="flex flex-col gap-2 p-4 border border-slate-200 rounded">
                <span class="text-[12px] text-slate-500">1. Châssis carte grise = châssis PRIMA ?</span>
                <select name="chassis_match" required class="form-select">
                    <option value="1" selected>Oui — identique</option>
                    <option value="0">Non — divergence</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 p-4 border border-slate-200 rounded">
                <span class="text-[12px] text-slate-500">2. Code équipement cohérent ?</span>
                <select name="equipment_code_match" required class="form-select">
                    <option value="1" selected>Oui — cohérent</option>
                    <option value="0">Non — écart</option>
                </select>
            </label>
            <label class="flex flex-col gap-2 p-4 border border-slate-200 rounded">
                <span class="text-[12px] text-slate-500">3. N° d'immobilisation cohérent ?</span>
                <select name="immobilisation_number_match" required class="form-select">
                    <option value="1" selected>Oui — cohérent</option>
                    <option value="0">Non — écart</option>
                </select>
            </label>
        </div>

        <div>
            <label class="block text-[13px] font-medium text-slate-700 mb-1">Motif (obligatoire si au moins un rejet)</label>
            <textarea name="chassis_discrepancy_notes" rows="3" class="form-control w-full">{{ old('chassis_discrepancy_notes', $registration->chassis_discrepancy_notes ?: $registration->rejection_reason) }}</textarea>
        </div>

        <div class="text-[11px] text-slate-500 bg-slate-50 rounded p-3">
            Si <strong>un seul</strong> rapprochement est en échec : la fiche passe en <strong>"Rejetée par DBCG"</strong> et le gestionnaire DLA est notifié pour correction. Si tout est OK : workflow final + notification DAS/DBCG/DFC/DLA (RG-F08-04).
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <x-btn variant="secondary" href="{{ route('f08.show', $registration) }}">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Enregistrer la vérification</x-btn>
        </div>
    </form>
</div>
@endsection
