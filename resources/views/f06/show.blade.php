@extends('layouts.app')

@section('title', 'Détail financement')
@section('header', 'Financement')

@section('content')
<x-page-header
    title="Financement — {{ optional($financing->order)->order_number }}"
    description="Mode : {{ $financing->mode === 'funds_own' ? 'Fonds propres' : 'Crédit-bail' }}{{ $financing->bank ? ' · Banque : '.$financing->bank->name : '' }}"
    back="{{ route('f06.index') }}">
    <x-slot name="actions">
        @if($financing->approval_status === 'approved')
            @if($financing->mode === 'funds_own')
                @can('financing.manage')
                    <x-btn variant="secondary" icon="edit-02" href="{{ route('f06.funds-own.edit', $financing) }}">Modifier étapes</x-btn>
                    @if(is_null($financing->dossier_transmitted_at))
                        <form method="POST" action="{{ route('f06.transmitDossier', $financing) }}" class="inline">
                            @csrf
                            <x-btn icon="send-01" type="submit">Transmettre à DL/Achats</x-btn>
                        </form>
                    @endif
                @endcan
            @else
                @can('financing.manage')
                    <x-btn icon="edit-02" href="{{ route('f06.credit-bail.edit', $financing) }}">Modifier étapes</x-btn>
                @endcan
            @endif
        @elseif($financing->approval_status === 'pending_validator_dfc')
            @role('validateur_dfc|admin_sodeci')
                <form method="POST" action="{{ route('f06.approve', $financing) }}" class="inline">
                    @csrf
                    <x-btn icon="check-circle" type="submit">Approuver (Validateur DFC)</x-btn>
                </form>
                <button type="button" onclick="document.getElementById('rejectForm').classList.toggle('hidden')" class="text-[13px] text-rose-600 hover:underline">Rejeter</button>
            @endrole
        @endif
    </x-slot>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">

        {{-- BPMN Workflow Validateur DFC --}}
        <div class="p-6 border border-slate-200">
            <x-section-title title="BPMN Validation" />
            <div class="flex items-center gap-3 flex-wrap">
                <div class="text-[13px]">
                    <span class="text-slate-500">Statut d'approbation :</span>
                    @if($financing->approval_status === 'pending_validator_dfc')
                        <x-badge tone="warning">Attente Validateur DFC</x-badge>
                    @elseif($financing->approval_status === 'approved')
                        <x-badge tone="success">Approuvé</x-badge>
                        @if($financing->approved_at)
                            <span class="text-slate-500">le {{ $financing->approved_at->format('d/m/Y') }}</span>
                        @endif
                    @elseif($financing->approval_status === 'rejected')
                        <x-badge tone="danger">Rejeté</x-badge>
                    @endif
                </div>
            </div>
            @if($financing->approval_status === 'rejected' && $financing->rejection_reason)
                <div class="mt-3 p-3 bg-rose-50 border border-rose-200 text-[13px] text-rose-800">
                    <strong>Motif de rejet :</strong> {{ $financing->rejection_reason }}
                </div>
            @endif
            @if($financing->mode === 'funds_own' && $financing->approval_status === 'approved')
                <div class="mt-3 text-[13px]">
                    <strong>Transmission DL/Achats :</strong>
                    @if($financing->dossier_transmitted_at)
                        <x-badge tone="success">Transmis le {{ $financing->dossier_transmitted_at->format('d/m/Y') }}</x-badge>
                    @else
                        <x-badge tone="warning">En attente de transmission</x-badge>
                    @endif
                </div>
            @endif
        </div>

        {{-- Rejet (caché par défaut) --}}
        <div id="rejectForm" class="p-6 border border-rose-200 bg-rose-50/40 hidden">
            <form method="POST" action="{{ route('f06.reject', $financing) }}">
                @csrf
                <x-section-title title="Rejeter le mode de financement" />
                <x-textarea name="rejection_reason" required rows="3" placeholder="Motif du rejet" class="mb-3" />
                <x-btn variant="danger" type="submit" size="sm">Confirmer le rejet</x-btn>
            </form>
        </div>

        @if($financing->derogation_motif)
            <div class="border-l-4 border-amber-500 bg-amber-50/40 p-4">
                <p class="text-[13px] font-semibold text-amber-800">Dérogation RG-F06-01 — validée le {{ optional($financing->derogation_validated_at)?->format('d/m/Y H:i') }}</p>
                <p class="text-[13px] text-slate-700 mt-1">{{ $financing->derogation_motif }}</p>
            </div>
        @endif

        <div class="p-6">
            <x-section-title title="Timeline des étapes" />
            @if($financing->mode === 'funds_own')
                <ol class="space-y-3 text-[13px] text-slate-700">
                    <li><strong class="text-slate-900">1.</strong> Référence commande J@DE : <span class="font-mono text-slate-900">{{ $financing->jade_order_reference ?? '—' }}</span></li>
                    <li><strong class="text-slate-900">2.</strong> Pro forma validée DCGFL :
                        @if($financing->pro_forma_invoice_path)
                            <span class="text-emerald-600">Uploadée</span>
                        @else <span class="text-slate-400">Non fournie</span>@endif
                    </li>
                    <li><strong class="text-slate-900">3.</strong> Clôture F14 :
                        @if($isReadyForClosure)
                            <x-badge tone="success">Prêt (CT-F06-03 OK)</x-badge>
                        @else <x-badge tone="warning">Bloqué par CT-F06-03</x-badge>@endif
                    </li>
                </ol>
            @else
                <ol class="space-y-3 text-[13px] text-slate-700">
                    <li><strong class="text-slate-900">1.</strong> Mail envoyé banque : {{ optional($financing->bank_mail_sent_date)?->format('d/m/Y') ?? '—' }}</li>
                    <li><strong class="text-slate-900">2.</strong> Contrat reçu : {{ optional($financing->contract_received_date)?->format('d/m/Y') ?? '—' }}</li>
                    <li><strong class="text-slate-900">3.</strong> Signé SODECI : {{ optional($financing->contract_signed_sodeci_date)?->format('d/m/Y') ?? '—' }}</li>
                    <li><strong class="text-slate-900">4.</strong> Signé Banque : {{ optional($financing->contract_signed_bank_date)?->format('d/m/Y') ?? '—' }}</li>
                    <li><strong class="text-slate-900">5.</strong> N° contrat : <span class="font-mono text-slate-900">{{ $financing->contract_number ?? '—' }}</span></li>
                    <li><strong class="text-slate-900">6.</strong> Bon financement : <span class="font-mono text-slate-900">{{ $financing->financing_bond_number ?? '—' }}</span> · date : {{ optional($financing->financing_bond_date)?->format('d/m/Y') ?? '—' }}</li>
                    <li><strong class="text-slate-900">7.</strong> Début retrait : {{ optional($financing->withdrawal_start_date)?->format('d/m/Y') ?? '—' }} · durée : {{ $financing->financing_duration_months ?? '—' }} mois</li>
                    <li><strong class="text-slate-900">8.</strong> Fin théorique : <span class="font-semibold text-slate-900">{{ $theoreticalEndDate?->format('d/m/Y') ?? '—' }}</span></li>
                    <li><strong class="text-slate-900">9.</strong> Clôture F14 :
                        @if($isReadyForClosure)
                            <x-badge tone="success">Prêt (CT-F06-03 OK)</x-badge>
                        @else <x-badge tone="warning">Bloqué par CT-F06-03</x-badge>@endif
                    </li>
                </ol>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="p-6">
            <x-section-title title="Informations" />
            <dl class="text-[13px] space-y-3">
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Mode</dt>
                     <dd class="text-slate-700 font-medium">{{ $financing->mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Tag financier</dt>
                     <dd>
                        @if($financing->tag === 'gage') <x-badge tone="info">Gage</x-badge>
                        @else <x-badge tone="brand">Fonds propre</x-badge>@endif
                     </dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Commande</dt>
                     <dd><a class="text-[#2DB56B] hover:underline" href="{{ route('f05.show', $financing->order) }}">{{ $financing->order?->order_number }}</a></dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Créé par</dt>
                     <dd class="text-slate-700">{{ $financing->creator?->name ?? '—' }} le {{ $financing->created_at->format('d/m/Y') }}</dd></div>
            </dl>
        </div>
    </div>
</div>
@endsection
