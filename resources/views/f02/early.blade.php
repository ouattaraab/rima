@extends('layouts.app')

@section('title', 'Demande de renouvellement anticipé')
@section('header', 'Renouvellement anticipé')

@section('content')
<div class="mx-auto max-w-5xl">
<x-page-header title="Renouvellement anticipé" description="Un renouvellement avant l’échéance théorique doit être justifié." :back="route('f02.index')" />

<div class="space-y-4">
    <x-alert type="warning">
        La demande est transmise en <strong>besoin hors budget</strong> pour validation DBCG puis DCGFL.
    </x-alert>

    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <x-card title="Véhicule concerné">
        <dl class="prima-dl">
            <div><dt>Immatriculation</dt><dd>{{ $vehicle->registration_number ?? '—' }}</dd></div>
            <div><dt>Marque / Modèle</dt><dd>{{ $vehicle->brand }} {{ $vehicle->model }}</dd></div>
            <div><dt>Échéance théorique</dt><dd>{{ $vehicle->theoretical_renewal_date ? \Illuminate\Support\Carbon::parse($vehicle->theoretical_renewal_date)->format('d/m/Y') : 'Non calculée' }}</dd></div>
            <div><dt>Direction</dt><dd>{{ $vehicle->user_direction ?? '—' }}</dd></div>
            <div><dt>Kilométrage</dt><dd>{{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }} km</dd></div>
            <div><dt>Mise en circulation</dt><dd>{{ optional($vehicle->commissioning_date)->format('d/m/Y') ?? '—' }}</dd></div>
        </dl>
    </x-card>

    <form method="POST" action="{{ route('f02.early', $vehicle) }}" class="space-y-4">
        @csrf

        <x-card title="Motivation">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-select name="motif" label="Motif" placeholder="— Sélectionner —" required>
                    <option value="Sinistre total" @selected(old('motif') === 'Sinistre total')>Sinistre total</option>
                    <option value="Panne majeure" @selected(old('motif') === 'Panne majeure')>Panne majeure non réparable économiquement</option>
                    <option value="Defaillance recurrente" @selected(old('motif') === 'Defaillance recurrente')>Défaillance récurrente</option>
                    <option value="Nomination nouveau cadre" @selected(old('motif') === 'Nomination nouveau cadre')>Nomination d'un nouveau cadre</option>
                    <option value="Vol" @selected(old('motif') === 'Vol')>Vol</option>
                    <option value="Autre" @selected(old('motif') === 'Autre')>Autre</option>
                </x-select>
                <x-textarea name="justification" label="Justification détaillée (20 caractères minimum)" rows="3" required minlength="20" class="md:col-span-2" />
            </div>
        </x-card>

        <x-card title="Paramètres de la demande">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-input name="requesting_direction" label="Direction demandeuse" required maxlength="50" :value="old('requesting_direction', $vehicle->user_direction ?? '')" />
                <x-input name="beneficiary_matricule" label="Matricule bénéficiaire" maxlength="10" :value="old('beneficiary_matricule', $vehicle->user_matricule ?? '')" />
                <x-input name="desired_delivery_date" label="Date de livraison souhaitée" type="date" :min="now()->addDay()->toDateString()" :value="old('desired_delivery_date')" />
                <x-input name="unit_estimate" label="Estimation unitaire (FCFA)" type="number" min="0" step="1000" :value="old('unit_estimate')" />
                <x-checkbox name="beneficiary_pool" value="1" label="Véhicule de pool (pas de matricule bénéficiaire)" :checked="(bool) old('beneficiary_pool')" class="md:col-span-2" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f02.index')">Annuler</x-btn>
            <x-btn type="submit" icon="flag-01">Créer la demande</x-btn>
        </div>
    </form>
</div>
</div>
@endsection
