@extends('layouts.app')
@section('title', 'Vérification DBCG')
@section('header', 'Immatriculations')
@section('content')

<x-page-header :title="'Vérification DBCG — '.$registration->number" description="Comparez la carte grise au châssis, au code équipement et au numéro d’immobilisation." :back="route('f08.show', $registration)" />

@if($errors->any())
<x-alert type="danger" class="mb-4">
    <ul class="list-disc pl-4">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</x-alert>
@endif

<div class="space-y-4">
    @if($registration->workflow_status === 'rejected_by_dbcg')
        <x-alert type="danger" title="Précédent rejet DBCG">{{ $registration->rejection_reason }}</x-alert>
    @endif

    <x-card title="Éléments enregistrés dans PRIMA">
        <dl class="prima-dl">
            <div><dt>Plaque définitive déclarée</dt><dd class="font-mono font-semibold">{{ $registration->number }}</dd></div>
            <div><dt>Châssis PRIMA</dt><dd class="font-mono font-semibold">{{ $registration->vehicle?->chassis_number ?? '?' }}</dd></div>
            <div><dt>Date carte grise</dt><dd>{{ $registration->issue_date?->format('d/m/Y') }}</dd></div>
            <div><dt>Pose des plaques</dt><dd>{{ $registration->posted_date?->format('d/m/Y') ?: '—' }}</dd></div>
            @if($registration->document_path)
                <div><dt>Carte grise</dt><dd><x-btn size="sm" variant="outline" icon="download-02" :href="asset('storage/' . $registration->document_path)" target="_blank">Télécharger</x-btn></dd></div>
            @endif
        </dl>
    </x-card>

    <form action="{{ route('f08.verify', $registration) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <x-card title="Rapprochement en 3 points">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <x-form-field label="1. Châssis carte grise = PRIMA ?" for="chassis_match">
                    <select name="chassis_match" id="chassis_match" required>
                        <option value="1" selected>Oui — identique</option>
                        <option value="0">Non — divergence</option>
                    </select>
                </x-form-field>
                <x-form-field label="2. Code équipement cohérent ?" for="equipment_code_match">
                    <select name="equipment_code_match" id="equipment_code_match" required>
                        <option value="1" selected>Oui — cohérent</option>
                        <option value="0">Non — écart</option>
                    </select>
                </x-form-field>
                <x-form-field label="3. N° d’immobilisation cohérent ?" for="immobilisation_number_match">
                    <select name="immobilisation_number_match" id="immobilisation_number_match" required>
                        <option value="1" selected>Oui — cohérent</option>
                        <option value="0">Non — écart</option>
                    </select>
                </x-form-field>
                <x-form-field label="Motif (obligatoire en cas de rejet)" for="chassis_discrepancy_notes" class="md:col-span-3">
                    <textarea name="chassis_discrepancy_notes" id="chassis_discrepancy_notes" rows="3">{{ old('chassis_discrepancy_notes', $registration->chassis_discrepancy_notes ?: $registration->rejection_reason) }}</textarea>
                </x-form-field>
            </div>
        </x-card>

        <x-alert type="info">
            Un seul point en échec fait passer la fiche en « Rejetée par DBCG » et notifie le gestionnaire DLA. Si tout est conforme, la DAS, la DBCG, la DFC et la DLA sont notifiées.
        </x-alert>

        <div class="flex items-center justify-end gap-3">
            <x-btn variant="outline" :href="route('f08.show', $registration)">Annuler</x-btn>
            <x-btn type="submit" icon="checkmark-circle-02">Enregistrer la vérification</x-btn>
        </div>
    </form>
</div>
@endsection
