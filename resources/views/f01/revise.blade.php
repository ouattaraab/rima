@extends('layouts.app')

@section('title', "Réviser le programme {$program->exercise_year}")
@section('header', "Réviser le programme {$program->exercise_year}")

@section('content')
<div class="mx-auto max-w-5xl">
@php $cibles = ['line_create' => 'Ajout de ligne', 'line_update' => 'Ligne modifiée', 'line_delete' => 'Ligne supprimée']; @endphp

<x-page-header :title="'Réviser le programme ' . $program->exercise_year" description="Chaque révision est appliquée immédiatement et conservée dans l’historique." :back="route('f01.show', $program)" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger" title="Veuillez corriger les erreurs">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('f01.revise', $program) }}" class="space-y-4">
        @csrf

        <x-card title="Motif et cible">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <x-textarea name="motif" label="Motif" :value="old('motif')" rows="3" required help="10 caractères minimum." class="md:col-span-2" />
                <x-select name="line_action" label="Que voulez-vous réviser ?" :value="old('line_action')" :options="['' => 'Les informations du programme', 'create' => 'Ajouter une ligne', 'update' => 'Modifier une ligne existante', 'delete' => 'Supprimer une ligne']" />
                <x-select name="line_id" label="Ligne concernée (modification ou suppression)" :value="old('line_id')">
                    <option value="">Aucune</option>
                    @foreach ($lines as $l)
                        <option value="{{ $l->id }}" @selected(old('line_id') === $l->id)>{{ $l->equipment_code }} - {{ $l->structure_code }} - {{ $l->beneficiary_matricule ?? 'Pool' }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-card>

        <x-card title="Informations du programme" description="Un champ laissé vide n’est pas modifié.">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-input name="budget_reference" label="Référence budget" :value="old('budget_reference', $program->budget_reference)" />
                <x-input name="dg_decision_reference" label="Référence décision DG" :value="old('dg_decision_reference', $program->dg_decision_reference)" />
                <x-input name="dg_decision_date" label="Date décision DG" type="date" :value="old('dg_decision_date', optional($program->dg_decision_date)->format('Y-m-d'))" />
                <x-input name="budget_validation_date" label="Date de validation du budget" type="date" :value="old('budget_validation_date', optional($program->budget_validation_date)->format('Y-m-d'))" />
                <x-input name="notified_amount" label="Montant notifié (FCFA)" type="number" step="0.01" :value="old('notified_amount', $program->notified_amount)" />
            </div>
        </x-card>

        <x-card title="Données de la ligne" description="Pour un ajout ou une modification de ligne.">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                <x-select name="line_nature" label="Nature" :value="old('line_nature')" :options="['' => '—', 'Vehicule' => 'Véhicule', 'Moto' => 'Moto']" />
                <x-select name="line_contract_type" label="Type de contrat" :value="old('line_contract_type')" :options="['' => '—', 'Flotte' => 'Flotte', 'Contrat' => 'Contrat']" />
                <x-input name="line_category_code" label="Catégorie" :value="old('line_category_code')" />
                <x-select name="line_need_type" label="Type de besoin" :value="old('line_need_type')" :options="['' => '—', 'renouvellement' => 'Renouvellement', 'extension' => 'Extension']" />
                <x-input name="line_equipment_code" label="Code équipement" :value="old('line_equipment_code')" />
                <x-input name="line_structure_code" label="Direction / Structure" :value="old('line_structure_code')" />
                <x-input name="line_beneficiary_matricule" label="Matricule bénéficiaire" :value="old('line_beneficiary_matricule')" />
                <x-input name="line_desired_delivery_date" label="Date de livraison souhaitée" type="date" :value="old('line_desired_delivery_date')" />
                <x-select name="line_quarter" label="Trimestre" :value="old('line_quarter')" :options="['' => '—', 1 => 'T1', 2 => 'T2', 3 => 'T3', 4 => 'T4']" />
                <x-input name="line_unit_budget" label="Budget unitaire (FCFA)" type="number" step="0.01" :value="old('line_unit_budget')" />
                <x-input name="line_budgeted_model_code" label="Modèle budgété" :value="old('line_budgeted_model_code')" />
                <x-input name="line_replaced_vehicle_chassis" label="Châssis remplacé" :value="old('line_replaced_vehicle_chassis')" />
                <x-select name="line_prevision_financing" label="Mode de financement" :value="old('line_prevision_financing')" :options="['' => '—', 'credit_bail' => 'Crédit-bail', 'funds_own' => 'Fonds propres']" />
                <x-checkbox name="line_beneficiary_pool" label="Véhicule de pool" :checked="old('line_beneficiary_pool')" class="self-end pb-2" />
                <x-textarea name="line_observations" label="Observations" :value="old('line_observations')" rows="2" class="md:col-span-2 xl:col-span-3" />
            </div>
        </x-card>

        <div class="flex justify-end gap-2">
            <x-btn variant="outline" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit">Appliquer la révision</x-btn>
        </div>
    </form>

    @if ($program->revisions_count > 0)
        <x-card :title="'Historique des révisions (' . $program->revisions_count . ')'">
            <div class="divide-y divide-white">
                @foreach ($program->revisions as $rev)
                    <div class="py-2">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[12px] text-slate-500">{{ $rev->created_at?->format('d/m/Y H:i') }} — {{ $rev->author?->full_name ?: 'inconnu' }}</span>
                            <x-badge tone="neutral">{{ $cibles[$rev->target] ?? 'Informations générales' }}</x-badge>
                        </div>
                        <p class="text-[13px] text-slate-700 mt-1">{{ $rev->motif }}</p>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
</div>
</div>
@endsection
