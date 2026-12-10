@extends('layouts.app')

@section('title', 'Demande ' . $request->request_number)
@section('header', 'Demande ' . $request->request_number)

@section('content')
@php
    use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
    use App\Domain\Incorporation\Models\OutOfBudgetRequest;

    $stateLabels = [
        'draft' => 'Brouillon',
        'submitted' => 'Soumise',
        'complement_requested' => 'À compléter',
        'reported' => 'Reportée',
        'validated' => 'Validée',
        'rejected' => 'Rejetée',
    ];
    $stateTones = [
        'draft' => 'draft',
        'submitted' => 'info',
        'complement_requested' => 'warning',
        'reported' => 'warning',
        'validated' => 'brand',
        'rejected' => 'danger',
    ];
    $motifLabel = OutOfBudgetRequest::MOTIFS[$request->motif] ?? $request->motif;
    $natureLabel = OutOfBudgetRequest::NATURES[$request->need_type] ?? $request->need_type;

    $attenteDcgfl = $requiresDcgfl && $request->state === 'validated' && $request->dcgfl_decision_date === null;
    $proprietaire = $request->created_by === auth()->id();
    $complementDcgfl = $request->complement_requested_by_role === 'dcgfl';

    $badge = $attenteDcgfl ? ['Validée DBCG', 'info'] : [$stateLabels[$request->state] ?? $request->state, $stateTones[$request->state] ?? 'neutral'];

    $attendu = match (true) {
        $request->state === 'draft' => 'À compléter avec les pièces obligatoires, puis à soumettre à la DBCG.',
        $request->state === 'submitted' => 'En attente de la décision de la DBCG.',
        $request->state === 'complement_requested' => 'Des compléments sont demandés' . ($complementDcgfl ? ' par la DCGFL' : ' par la DBCG') . ' : complétez la demande puis soumettez-la à nouveau.',
        $request->state === 'reported' => 'Demande reportée' . ($request->reexamination_date ? ' : réexamen prévu le ' . $request->reexamination_date->format('d/m/Y') : '') . '.',
        $attenteDcgfl => 'En attente de la co-validation de la DCGFL.',
        $request->state === 'validated' => 'Demande validée : aucune action attendue.',
        $request->state === 'rejected' => 'Demande rejetée : consultation seule.',
        default => '',
    };
@endphp

<x-page-header :title="'Demande ' . $request->request_number" :description="$natureLabel . ' — ' . $request->requesting_direction" :back="route('f03.index')" />

<div class="space-y-4">
    @if ($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    @endif

    <x-card>
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <x-badge :tone="$badge[1]">{{ $badge[0] }}</x-badge>
                <p class="text-[13px] text-slate-700">{{ $attendu }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if (in_array($request->state, ['draft', 'submitted', 'complement_requested'], true) && $proprietaire)
                    <x-btn variant="danger-outline" icon="cancel-01" :href="route('f03.cancel.form', $request)">Annuler la demande</x-btn>
                @endif

                @if (in_array($request->state, ['draft', 'complement_requested'], true) && $proprietaire)
                    <x-btn variant="outline" icon="edit-02" :href="route('f03.edit', $request)">{{ $request->state === 'draft' ? 'Modifier' : 'Compléter' }}</x-btn>
                    <form method="POST" action="{{ route('f03.submit', $request) }}" data-confirm="La demande sera transmise à la DBCG et ne sera plus modifiable." data-confirm-title="Soumettre la demande ?" data-confirm-label="Soumettre">
                        @csrf
                        <x-btn type="submit" icon="upload-02">{{ $request->state === 'draft' ? 'Soumettre à la DBCG' : 'Soumettre à nouveau' }}</x-btn>
                    </form>
                @endif

                @can('out_of_budget.validate_dbcg')
                    @if ($request->state === 'submitted')
                        <x-btn variant="danger-outline" icon="cancel-01" :href="route('f03.reject.form', $request)">Rejeter</x-btn>
                        <x-btn variant="outline" icon="clock-01" :href="route('f03.report.form', $request)">Reporter</x-btn>
                        <x-btn variant="outline" icon="help-circle" :href="route('f03.complement.form', $request)">Demander un complément</x-btn>
                        <x-btn icon="tick-02" :href="route('f03.validate.dbcg.form', $request)">Valider (DBCG)</x-btn>
                    @endif
                @endcan

                @can('out_of_budget.validate_dcgfl')
                    @if ($attenteDcgfl)
                        <x-btn icon="checkmark-circle-02" :href="route('f03.validate.dcgfl.form', $request)">Statuer (DCGFL)</x-btn>
                    @endif
                @endcan
            </div>
        </div>
    </x-card>

    @if ($attenteDcgfl && $request->need_type === 'renouvellement_anticipe')
        <x-alert type="warning" title="Renouvellement anticipé">La co-validation DCGFL est obligatoire, quel que soit le montant.</x-alert>
    @endif

    @if ($request->programLines->count())
        <x-alert type="success" title="Ligne de programme créée">
            Ligne <strong class="font-mono">{{ $request->programLines->first()->equipment_code }}</strong> créée.
            La DLA a été notifiée pour le sourcing.
        </x-alert>
    @endif

    <x-card title="Informations">
        <dl class="prima-dl">
            <div><dt>Motif</dt><dd>{{ $motifLabel }}</dd></div>
            <div><dt>Nature du besoin</dt><dd>{{ $natureLabel }}</dd></div>
            <div><dt>Type / Catégorie</dt><dd>{{ $request->nature === 'Vehicule' ? 'Véhicule' : $request->nature }} / {{ $request->category_code }}</dd></div>
            <div><dt>Quantité</dt><dd>{{ $request->quantity }}</dd></div>
            <div><dt>Budget unitaire</dt><dd>{{ number_format((float) $request->unit_estimate, 0, ',', ' ') }} FCFA</dd></div>
            <div><dt>Enveloppe totale</dt><dd class="font-bold">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</dd></div>
            <div><dt>Date souhaitée</dt><dd>{{ $request->desired_delivery_date?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Bénéficiaire</dt><dd>{{ $request->beneficiary_pool ? 'Pool' : ($request->beneficiary_matricule ?: '—') }}</dd></div>
            @if ($request->replacedVehicle)
                <div><dt>Véhicule remplacé</dt><dd class="font-mono">{{ $request->replacedVehicle->chassis_number ?? $request->replaced_vehicle_id }}</dd></div>
            @endif
        </dl>
        @if ($request->dbcg_availability_notes)
            <dl class="prima-dl mt-3"><div style="grid-column: 1 / -1"><dt>Notes de complément</dt><dd class="whitespace-pre-line">{{ $request->dbcg_availability_notes }}</dd></div></dl>
        @endif
    </x-card>

    <x-card title="Justification">
        <p class="text-[13px] text-slate-700 whitespace-pre-line">{{ $request->detailed_justification ?: '—' }}</p>
    </x-card>

    <x-card :title="'Pièces jointes (' . $request->attachments->count() . ')'">
        <ul class="space-y-2">
            @forelse ($request->attachments as $att)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-md bg-white px-3 py-2 text-[13px]">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-icon name="attachment-01" size="sm" class="text-slate-400" />
                        <span class="text-slate-900 font-medium truncate">{{ $att->original_name }}</span>
                        <span class="text-[12px] text-slate-500">{{ OutOfBudgetAttachment::ATTACHMENT_TYPES[$att->type] ?? $att->type }} · {{ round(($att->size_bytes ?? 0) / 1024) }} Ko · {{ $att->uploaded_at?->format('d/m/Y') }}</span>
                    </div>
                    <x-btn size="sm" variant="outline" icon="download-02" :href="route('f03.attachments.download', $att)">Télécharger</x-btn>
                </li>
            @empty
                <li class="text-[13px] text-slate-500">Aucune pièce jointe.</li>
            @endforelse
        </ul>
    </x-card>

    <x-card title="Historique des décisions">
        <ol class="space-y-3 text-[13px]">
            <li>
                <time class="text-[12px] text-slate-500">{{ $request->created_at->format('d/m/Y H:i') }}</time>
                <p class="font-medium text-slate-900">Création par {{ $request->creator?->full_name ?: '—' }}</p>
            </li>
            @if ($request->submission_date)
                <li>
                    <time class="text-[12px] text-slate-500">{{ $request->submission_date->format('d/m/Y H:i') }}</time>
                    <p class="font-medium text-slate-900">Soumission</p>
                </li>
            @endif
            @if ($request->state === 'complement_requested' && $request->dbcg_decision_date)
                <li>
                    <time class="text-[12px] text-slate-500">{{ $request->dbcg_decision_date->format('d/m/Y H:i') }}</time>
                    <p class="font-medium text-slate-900">Complément demandé par {{ ($complementDcgfl ? $request->dcgflDecider?->full_name : $request->dbcgDecider?->full_name) ?: '—' }}</p>
                    @if ($request->dbcg_availability_notes)
                        <p class="text-[12px] text-slate-500 italic">{{ $request->dbcg_availability_notes }}</p>
                    @endif
                </li>
            @elseif ($request->dbcg_decision_date)
                <li>
                    <time class="text-[12px] text-slate-500">{{ $request->dbcg_decision_date->format('d/m/Y H:i') }}</time>
                    <p class="font-medium text-slate-900">Décision DBCG par {{ $request->dbcgDecider?->full_name ?: '—' }}</p>
                    @if ($request->dbcg_decision_motif)
                        <p class="text-[12px] text-slate-500 italic">{{ $request->dbcg_decision_motif }}</p>
                    @endif
                </li>
            @endif
            @if ($request->dcgfl_decision_date)
                <li>
                    <time class="text-[12px] text-slate-500">{{ $request->dcgfl_decision_date->format('d/m/Y H:i') }}</time>
                    <p class="font-medium text-slate-900">Décision DCGFL par {{ $request->dcgflDecider?->full_name ?: '—' }}</p>
                    @if ($request->dcgfl_decision_motif)
                        <p class="text-[12px] text-slate-500 italic">{{ $request->dcgfl_decision_motif }}</p>
                    @endif
                </li>
            @endif
            @if ($request->reexamination_date && $request->state === 'reported')
                <li>
                    <time class="text-[12px] text-slate-500">Prévu le {{ $request->reexamination_date->format('d/m/Y') }}</time>
                    <p class="font-medium text-slate-900">Réexamen automatique</p>
                </li>
            @endif
        </ol>
    </x-card>
</div>
@endsection
