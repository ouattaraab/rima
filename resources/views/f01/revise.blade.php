@extends('layouts.app')

@section('title', "Reviser le programme {$program->exercise_year}")
@section('header', "Reviser le programme {$program->exercise_year}")

@section('content')
<x-page-header title="Revision tracee" description="Programme {{ $program->exercise_year }} - RG-F01-09 : motif obligatoire, pas de workflow." :back="route('f01.show', $program)" />

<div class="mx-auto max-w-5xl">
    @if ($errors->any())
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('f01.revise', $program) }}" class="space-y-0">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Motif de la revision</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Obligatoire, consigne dans le journal d'audit (RG-F01-09).</p>
            </div>
            <div class="lg:col-span-2">
                <x-textarea name="motif" label="Motif" :value="old('motif')" rows="3" required help="Minimum 10 caracteres." />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Cible de la revision</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">Cartouche (par defaut) ou une ligne precise.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="line_action" label="Action sur une ligne" :value="old('line_action')" :options="['' => 'Modifier le cartouche programme', 'create' => 'Ajouter une ligne', 'update' => 'Modifier une ligne existante', 'delete' => 'Supprimer une ligne']" />
                <x-select name="line_id" label="Ligne ciblee (update/delete)" :value="old('line_id')">
                    <option value="">-- (pour create / cartouche) --</option>
                    @foreach ($lines as $l)
                        <option value="{{ $l->id }}" @selected(old('line_id') === $l->id)>{{ $l->equipment_code }} - {{ $l->structure_code }} - {{ $l->beneficiary_matricule ?? 'Pool' }}</option>
                    @endforeach
                </x-select>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Revision du cartouche</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">A ne remplir que pour une revision du cartouche.</p>
                <p class="text-[12px] text-amber-600 mt-2 leading-relaxed"><strong>Astuce :</strong> laissez un champ vide pour ne PAS le modifier. Pour corriger une valeur, saisissez la nouvelle (l'ancienne sera remplacee). Pour simplement retirer une valeur, utilisez la Corbeille (bientot disponible).</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="budget_reference" label="Reference budget" :value="old('budget_reference', $program->budget_reference)" />
                <x-input name="dg_decision_reference" label="Reference decision DG" :value="old('dg_decision_reference', $program->dg_decision_reference)" />
                <x-input name="dg_decision_date" label="Date decision DG" type="date" :value="old('dg_decision_date', optional($program->dg_decision_date)->format('Y-m-d'))" />
                <x-input name="budget_validation_date" label="Date validation budget" type="date" :value="old('budget_validation_date', optional($program->budget_validation_date)->format('Y-m-d'))" />
                <x-input name="notified_amount" label="Montant notifie (FCFA)" type="number" step="0.01" :value="old('notified_amount', $program->notified_amount)" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-x-12 gap-y-5 py-8 border-b border-slate-200">
            <div>
                <p class="text-[13px] font-semibold text-slate-900">Donnees de la ligne</p>
                <p class="text-[12px] text-slate-400 mt-1 leading-relaxed">A remplir pour l'ajout ou la mise a jour d'une ligne.</p>
            </div>
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-select name="line_nature" label="Nature" :value="old('line_nature')" :options="['' => '--', 'Vehicule' => 'Vehicule', 'Moto' => 'Moto']" />
                <x-select name="line_contract_type" label="Type de contrat" :value="old('line_contract_type')" :options="['' => '--', 'Flotte' => 'Flotte', 'Contrat' => 'Contrat']" />
                <x-input name="line_category_code" label="Categorie" :value="old('line_category_code')" />
                <x-select name="line_need_type" label="Type de besoin" :value="old('line_need_type')" :options="['' => '--', 'renouvellement' => 'Renouvellement', 'extension' => 'Extension']" />
                <x-input name="line_equipment_code" label="Code equipement" :value="old('line_equipment_code')" />
                <x-input name="line_structure_code" label="Direction / Structure" :value="old('line_structure_code')" />
                <x-input name="line_beneficiary_matricule" label="Matricule beneficiaire" :value="old('line_beneficiary_matricule')" />
                <x-checkbox name="line_beneficiary_pool" label="Pool" :checked="old('line_beneficiary_pool')" />
                <x-input name="line_desired_delivery_date" label="Date livraison souhaitee" type="date" :value="old('line_desired_delivery_date')" />
                <x-select name="line_quarter" label="Trimestre" :value="old('line_quarter')" :options="['' => '--', 1 => 'Q1', 2 => 'Q2', 3 => 'Q3', 4 => 'Q4']" />
                <x-input name="line_unit_budget" label="Budget unitaire (FCFA)" type="number" step="0.01" :value="old('line_unit_budget')" />
                <x-input name="line_budgeted_model_code" label="Modele budgete (F41)" :value="old('line_budgeted_model_code')" />
                <x-input name="line_replaced_vehicle_chassis" label="Chassis remplace" :value="old('line_replaced_vehicle_chassis')" />
                <x-select name="line_prevision_financing" label="Mode financement" :value="old('line_prevision_financing')" :options="['' => '--', 'credit_bail' => 'Credit-bail', 'funds_own' => 'Fonds propres']" />
                <div class="sm:col-span-2">
                    <x-textarea name="line_observations" label="Observations" :value="old('line_observations')" rows="2" />
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-6">
            <x-btn variant="secondary" :href="route('f01.show', $program)">Annuler</x-btn>
            <x-btn type="submit">Appliquer la revision</x-btn>
        </div>
    </form>

    @if ($program->revisions_count > 0)
        <div class="mt-10">
            <h3 class="text-[13px] font-semibold text-slate-900 mb-3">Historique des revisions ({{ $program->revisions_count }})</h3>
            <div class="divide-y divide-slate-200 border-t border-b border-slate-200">
                @foreach ($program->revisions as $rev)
                    <div class="py-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[12px] text-slate-500">{{ $rev->created_at?->format('d/m/Y H:i') }} - {{ optional($rev->author)->name ?? 'inconnu' }}</span>
                            <x-badge tone="neutral">{{ $rev->target }}</x-badge>
                        </div>
                        <p class="text-[13px] text-slate-700 mt-1">{{ $rev->motif }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
