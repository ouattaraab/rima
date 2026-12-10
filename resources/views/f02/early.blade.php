@extends('layouts.app')

@section('title', 'Demande de renouvellement anticipé')
@section('header', 'Renouvellement anticipé')

@section('content')
<x-page-header title="Renouvellement anticipé" description="Un renouvellement avant la date d'échéance théorique nécessite une justification tracée (RG-F02-06)." :back="route('f02.index')" />

<div class="mx-auto max-w-4xl">
    <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-[13px] text-slate-700 leading-relaxed">
        <strong class="text-amber-700">RG-F02-06.</strong>
        La demande sera basculée en circuit <strong>Besoin hors budget</strong> pour validation DBCG/DCGFL.
    </div>

    <div class="mb-6">
        <div class="px-5 py-3 border-b border-slate-200">
            <p class="text-[13px] font-semibold text-slate-900">Véhicule concerné</p>
        </div>
        <div class="p-5 grid grid-cols-2 md:grid-cols-3 gap-4 text-[13px]">
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Immatriculation</p><p class="text-slate-900 font-medium mt-0.5">{{ $vehicle->registration_number ?? '—' }}</p></div>
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Marque / Modèle</p><p class="text-slate-900 font-medium mt-0.5">{{ $vehicle->brand }} {{ $vehicle->model }}</p></div>
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Échéance théorique</p><p class="text-slate-900 font-medium mt-0.5">{{ $vehicle->theoretical_renewal_date ? \Illuminate\Support\Carbon::parse($vehicle->theoretical_renewal_date)->format('d/m/Y') : 'Non calculée' }}</p></div>
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Direction</p><p class="text-slate-900 font-medium mt-0.5">{{ $vehicle->user_direction ?? '—' }}</p></div>
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Kilométrage</p><p class="text-slate-900 font-medium mt-0.5">{{ number_format($vehicle->mileage ?? 0, 0, ',', ' ') }} km</p></div>
            <div><p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Mise en circulation</p><p class="text-slate-900 font-medium mt-0.5">{{ optional($vehicle->commissioning_date)->format('d/m/Y') ?? '—' }}</p></div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('f02.early', $vehicle) }}" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Motivation</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Motif principal et justification détaillée.</p>
            </div>
            <div class="lg:col-span-2 space-y-4">
                <x-select name="motif" label="Motif" placeholder="— Sélectionner —" required>
                    <option value="Sinistre total" @selected(old('motif') === 'Sinistre total')>Sinistre total</option>
                    <option value="Panne majeure" @selected(old('motif') === 'Panne majeure')>Panne majeure non réparable économiquement</option>
                    <option value="Defaillance recurrente" @selected(old('motif') === 'Defaillance recurrente')>Défaillance récurrente</option>
                    <option value="Nomination nouveau cadre" @selected(old('motif') === 'Nomination nouveau cadre')>Nomination d'un nouveau cadre</option>
                    <option value="Vol" @selected(old('motif') === 'Vol')>Vol</option>
                    <option value="Autre" @selected(old('motif') === 'Autre')>Autre</option>
                </x-select>
                <x-textarea name="justification" label="Justification détaillée (min. 20 car.)" rows="4" required minlength="20" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Paramètres de la demande</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Direction demandeuse, bénéficiaire et estimation.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="requesting_direction" label="Direction demandeuse" required maxlength="50" :value="old('requesting_direction', $vehicle->user_direction ?? '')" />
                <x-input name="beneficiary_matricule" label="Matricule bénéficiaire" maxlength="10" :value="old('beneficiary_matricule', $vehicle->user_matricule ?? '')" />
                <x-input name="desired_delivery_date" label="Date de livraison souhaitée" type="date" :min="now()->addDay()->toDateString()" :value="old('desired_delivery_date')" />
                <x-input name="unit_estimate" label="Estimation unitaire (FCFA)" type="number" min="0" step="1000" :value="old('unit_estimate')" />
                <x-checkbox name="beneficiary_pool" value="1" label="Véhicule de pool (pas de matricule bénéficiaire)" :checked="(bool) old('beneficiary_pool')" class="sm:col-span-2" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f02.index')">Annuler</x-btn>
            <x-btn type="submit" icon="flag-01">Créer la demande hors budget</x-btn>
        </div>
    </form>
</div>
@endsection
