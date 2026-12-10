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
@endphp

<x-page-header title="Demande {{ $request->request_number }}" description="{{ $natureLabel }} — {{ $request->requesting_direction }}" :back="route('f03.index')">
    <x-slot name="actions">
        <x-badge :tone="$stateTones[$request->state] ?? 'neutral'">{{ $stateLabels[$request->state] ?? $request->state }}</x-badge>
    </x-slot>
</x-page-header>

@if ($errors->any())
    <div class="mb-4">
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

    <div class="border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200">
            <p class="text-[13px] font-semibold text-slate-900">Informations</p>
        </div>
        <dl class="p-5 text-[13px] space-y-3">
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Motif (CDC)</dt><dd class="text-slate-900 font-medium mt-0.5">{{ $motifLabel }}</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Nature (CDC)</dt><dd class="text-slate-900 font-medium mt-0.5">{{ $natureLabel }}</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Type / Catégorie</dt><dd class="text-slate-700 mt-0.5">{{ $request->nature }} / {{ $request->category_code }}</dd></div>
            @if ($request->dbcg_availability_notes)
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Notes DBCG</dt><dd class="text-slate-700 mt-0.5 whitespace-pre-line">{{ $request->dbcg_availability_notes }}</dd></div>
            @endif
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Quantité</dt><dd class="text-slate-700 mt-0.5">{{ $request->quantity }}</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Budget unitaire</dt><dd class="text-slate-700 font-mono mt-0.5">{{ number_format((float) $request->unit_estimate, 0, ',', ' ') }} FCFA</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Enveloppe totale</dt><dd class="text-slate-900 font-mono font-bold mt-0.5">{{ number_format((float) $request->unit_estimate * (int) $request->quantity, 0, ',', ' ') }} FCFA</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Date souhaitée</dt><dd class="text-slate-700 mt-0.5">{{ $request->desired_delivery_date?->format('d/m/Y') }}</dd></div>
            <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Bénéficiaire</dt><dd class="text-slate-700 mt-0.5">{{ $request->beneficiary_pool ? 'Pool' : ($request->beneficiary_matricule ?: '—') }}</dd></div>
            @if ($request->replacedVehicle)
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Véhicule remplacé</dt><dd class="text-slate-700 font-mono text-[12px] mt-0.5">{{ $request->replacedVehicle->chassis_number ?? $request->replaced_vehicle_id }}</dd></div>
            @endif
        </dl>
    </div>

    <div class="lg:col-span-2">
        <div class="px-5 py-3 border-b border-slate-200">
            <p class="text-[13px] font-semibold text-slate-900">Justification</p>
        </div>
        <div class="p-5">
            <p class="text-[13px] text-slate-700 whitespace-pre-line leading-relaxed">{{ $request->detailed_justification }}</p>
        </div>
        <div class="px-5 py-3 border-t border-slate-200">
            <p class="text-[13px] font-semibold text-slate-900">Pièces jointes ({{ $request->attachments->count() }})</p>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($request->attachments as $att)
                <li class="px-5 py-3 flex items-center justify-between text-[13px]">
                    <div class="min-w-0 flex-1">
                        <x-icon name="attachment-01" size="sm" class="inline text-slate-400" />
                        <span class="text-slate-900 font-medium ml-1">{{ $att->original_name }}</span>
                        <span class="text-[11px] text-slate-500 ml-2">({{ OutOfBudgetAttachment::ATTACHMENT_TYPES[$att->type] ?? $att->type }}, {{ round(($att->size_bytes ?? 0) / 1024) }} Ko)</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('f03.attachments.download', $att) }}" class="text-[12px] text-[#2DB56B] hover:text-[#009845] underline">Télécharger</a>
                        <span class="text-[11px] text-slate-500">{{ $att->uploaded_at?->format('d/m/Y') }}</span>
                    </div>
                </li>
            @empty
                <li class="px-5 py-3 text-[13px] text-slate-500">Aucune pièce jointe.</li>
            @endforelse
        </ul>
    </div>
</div>

<div class="mb-6">
    <div class="px-5 py-3 border-b border-slate-200">
        <p class="text-[13px] font-semibold text-slate-900">Timeline des décisions</p>
    </div>
    <ol class="relative border-l border-slate-200 ml-6 my-5 space-y-5">
        <li class="ml-4">
            <div class="absolute -left-2 w-4 h-4 bg-slate-400 rounded-full"></div>
            <time class="text-[11px] text-slate-500">{{ $request->created_at->format('d/m/Y H:i') }}</time>
            <p class="text-[13px] font-medium text-slate-900">Création par {{ $request->creator?->full_name ?: '—' }}</p>
        </li>
        @if ($request->submission_date)
            <li class="ml-4">
                <div class="absolute -left-2 w-4 h-4 bg-sky-500 rounded-full"></div>
                <time class="text-[11px] text-slate-500">{{ $request->submission_date->format('d/m/Y H:i') }}</time>
                <p class="text-[13px] font-medium text-slate-900">Soumission</p>
            </li>
        @endif
        @if ($request->state === 'complement_requested' && $request->dbcg_decision_date)
            <li class="ml-4">
                <div class="absolute -left-2 w-4 h-4 bg-amber-500 rounded-full"></div>
                <time class="text-[11px] text-slate-500">{{ $request->dbcg_decision_date->format('d/m/Y H:i') }}</time>
                <p class="text-[13px] font-medium text-slate-900">Complément demandé par {{ $request->dbcgDecider?->full_name ?: '—' }}</p>
                @if ($request->dbcg_availability_notes)
                    <p class="text-[12px] text-slate-500 mt-1 italic">{{ $request->dbcg_availability_notes }}</p>
                @endif
            </li>
        @elseif ($request->dbcg_decision_date)
            <li class="ml-4">
                <div class="absolute -left-2 w-4 h-4 bg-emerald-500 rounded-full"></div>
                <time class="text-[11px] text-slate-500">{{ $request->dbcg_decision_date->format('d/m/Y H:i') }}</time>
                <p class="text-[13px] font-medium text-slate-900">Décision DBCG par {{ $request->dbcgDecider?->full_name ?: '—' }}</p>
                @if ($request->dbcg_decision_motif)
                    <p class="text-[12px] text-slate-500 mt-1 italic">{{ $request->dbcg_decision_motif }}</p>
                @endif
            </li>
        @endif
        @if ($request->dcgfl_decision_date)
            <li class="ml-4">
                <div class="absolute -left-2 w-4 h-4 bg-[#2DB56B] rounded-full"></div>
                <time class="text-[11px] text-slate-500">{{ $request->dcgfl_decision_date->format('d/m/Y H:i') }}</time>
                <p class="text-[13px] font-medium text-slate-900">Co-validation DCGFL par {{ $request->dcgflDecider?->full_name ?: '—' }}</p>
                @if ($request->dcgfl_decision_motif)
                    <p class="text-[12px] text-slate-500 mt-1 italic">{{ $request->dcgfl_decision_motif }}</p>
                @endif
            </li>
        @endif
        @if ($request->reexamination_date && $request->state === 'reported')
            <li class="ml-4">
                <div class="absolute -left-2 w-4 h-4 bg-amber-500 rounded-full"></div>
                <time class="text-[11px] text-slate-500">Prévu le {{ $request->reexamination_date->format('d/m/Y') }}</time>
                <p class="text-[13px] font-medium text-slate-900">Réexamen automatique</p>
            </li>
        @endif
    </ol>
</div>

@if ($requiresDcgfl && $request->state === 'validated' && $request->dcgfl_decision_date === null)
    <div class="mb-6">
        <x-alert type="warning" title="Co-validation DCGFL requise">
            @if ($request->need_type === 'renouvellement_anticipe')
                Renouvellement anticipé : co-validation DCGFL <strong>inconditionnelle</strong> (RG-F02-06).
            @else
                Montant au-delà du seuil PRM-18 : co-validation DCGFL requise.
            @endif
        </x-alert>
    </div>
@endif

@can('out_of_budget.validate_dcgfl')
    @if ($request->state === 'submitted')
        <div class="mb-6">
            <x-alert type="info" title="En attente de validation DBCG">
                Le circuit hors budget prévoit une <strong>validation DBCG</strong> avant la co-validation DCGFL.
                @if ($request->need_type === 'renouvellement_anticipe')
                    Pour ce renouvellement anticipé, la co-validation DCGFL sera <strong>inconditionnelle</strong> dès que DBCG aura statué (RG-F02-06).
                @endif
            </x-alert>
        </div>
    @endif
@endcan

@if ($request->programLines->count())
    <div class="mb-6">
        <x-alert type="success" title="Ligne de programme créée">
            Ligne <strong class="font-mono">{{ $request->programLines->first()->equipment_code }}</strong>
            (statut : {{ $request->programLines->first()->status }}).
            La DLA a été notifiée pour traitement en F04 sourcing (RG-F03-04).
        </x-alert>
    </div>
@endif

<div class="flex flex-wrap items-center gap-3 pt-5 border-t border-slate-200">
    @if ($request->state === 'draft' && $request->created_by === auth()->id())
        <x-btn variant="secondary" size="sm" icon="edit-02" :href="route('f03.edit', $request)">Modifier</x-btn>
        <form method="POST" action="{{ route('f03.submit', $request) }}" class="inline">@csrf
            <x-btn type="submit" size="sm" icon="upload-02">Soumettre à la DBCG</x-btn>
        </form>
        <x-btn variant="danger-outline" size="sm" icon="cancel-01" :href="route('f03.cancel.form', $request)">Annuler</x-btn>
    @endif

    @if ($request->state === 'complement_requested' && $request->created_by === auth()->id())
        <x-btn variant="secondary" size="sm" icon="edit-02" :href="route('f03.edit', $request)">Compléter la demande</x-btn>
        <form method="POST" action="{{ route('f03.submit', $request) }}" class="inline">@csrf
            <x-btn type="submit" size="sm" icon="upload-02">Re-soumettre</x-btn>
        </form>
        <x-btn variant="danger-outline" size="sm" icon="cancel-01" :href="route('f03.cancel.form', $request)">Annuler</x-btn>
    @endif

    @if ($request->state === 'submitted' && $request->created_by === auth()->id())
        <x-btn variant="danger-outline" size="sm" icon="cancel-01" :href="route('f03.cancel.form', $request)">Annuler</x-btn>
    @endif

    @can('out_of_budget.validate_dbcg')
        @if ($request->state === 'submitted')
            <x-btn size="sm" icon="tick-02" :href="route('f03.validate.dbcg.form', $request)">Valider (DBCG)</x-btn>
            <x-btn variant="secondary" size="sm" icon="help-circle" :href="route('f03.complement.form', $request)">Demander complément</x-btn>
            <x-btn variant="secondary" size="sm" icon="clock-01" :href="route('f03.report.form', $request)">Reporter</x-btn>
            <x-btn variant="danger-outline" size="sm" icon="cancel-01" :href="route('f03.reject.form', $request)">Rejeter</x-btn>
        @endif
    @endcan

    @can('out_of_budget.validate_dcgfl')
        @if ($request->state === 'validated' && $requiresDcgfl && $request->dcgfl_decision_date === null)
            <x-btn size="sm" icon="checkmark-circle-02" :href="route('f03.validate.dcgfl.form', $request)">Co-valider (DCGFL)</x-btn>
        @endif
    @endcan
</div>
@endsection
