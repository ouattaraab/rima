@extends('layouts.app')

@section('title', 'Détail du financement')
@section('header', 'Financement')

@section('content')
@php
    $fondsPropres = $financing->mode === 'funds_own';
    $statut = $financing->approval_status;
    [$libelle, $ton] = [
        'pending_validator_dfc' => ['Approbation DFC attendue', 'warning'],
        'approved' => ['Approuvé', 'success'],
        'rejected' => ['Rejeté', 'danger'],
    ][$statut] ?? [$statut, 'neutral'];

    $attendu = match (true) {
        $statut === 'pending_validator_dfc' => 'Approbation ou rejet par le validateur DFC.',
        $statut === 'rejected' => 'Créer un nouveau financement depuis la fiche de la commande.',
        $fondsPropres && ! $isReadyForClosure => 'Renseigner la référence J@DE et la pro forma.',
        $fondsPropres && is_null($financing->dossier_transmitted_at) => 'Transmettre le dossier à DL/Achats.',
        ! $fondsPropres && ! $isReadyForClosure => 'Compléter les étapes du crédit-bail.',
        default => 'Aucune : le dossier est complet.',
    };
@endphp

<x-page-header
    :title="'Financement — ' . optional($financing->order)->order_number"
    :description="($fondsPropres ? 'Fonds propres' : 'Crédit-bail') . ($financing->bank ? ' · Banque : ' . $financing->bank->name : '')"
    :back="route('f06.index')">
    <x-slot name="actions">
        @if ($statut === 'approved')
            @if ($fondsPropres)
                @can('financing.manage')
                    <x-btn :variant="$isReadyForClosure ? 'secondary' : 'primary'" icon="edit-02" :href="route('f06.funds-own.edit', $financing)">Modifier les étapes</x-btn>
                    @if (is_null($financing->dossier_transmitted_at))
                        <form method="POST" action="{{ route('f06.transmitDossier', $financing) }}" class="inline"
                              data-confirm="Le dossier sera marqué comme transmis à DL/Achats à la date du jour." data-confirm-title="Transmettre le dossier ?" data-confirm-label="Transmettre">
                            @csrf
                            <x-btn :variant="$isReadyForClosure ? 'primary' : 'secondary'" icon="mail-01" type="submit">Transmettre à DL/Achats</x-btn>
                        </form>
                    @endif
                @endcan
            @else
                @can('financing.manage')
                    <x-btn icon="edit-02" :href="route('f06.credit-bail.edit', $financing)">Modifier les étapes</x-btn>
                @endcan
            @endif
        @elseif ($statut === 'pending_validator_dfc')
            @role('validateur_dfc|admin_sodeci')
                <x-btn variant="danger-outline" icon="cancel-01" data-modal-open="rejeter-financement">Rejeter</x-btn>
                <form method="POST" action="{{ route('f06.approve', $financing) }}" class="inline"
                      data-confirm="Le mode de financement sera approuvé et la DLA informée." data-confirm-title="Approuver le financement ?" data-confirm-label="Approuver">
                    @csrf
                    <x-btn icon="checkmark-circle-02" type="submit">Approuver</x-btn>
                </form>
            @endrole
        @endif
    </x-slot>
</x-page-header>

<div class="space-y-4">
    <div class="prima-card flex flex-wrap items-center gap-3 px-4 py-3">
        <x-badge :tone="$ton">{{ $libelle }}</x-badge>
        @if ($statut === 'approved' && $financing->approved_at)
            <span class="text-[12px] text-slate-500">le {{ $financing->approved_at->format('d/m/Y') }}</span>
        @endif
        <p class="text-[13px] text-slate-700">Action attendue : <strong class="text-slate-900">{{ $attendu }}</strong></p>
    </div>

    @if ($errors->any())
        <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    @if ($statut === 'rejected' && $financing->rejection_reason)
        <x-alert type="danger" title="Motif du rejet">{{ $financing->rejection_reason }}</x-alert>
    @endif

    @if ($financing->derogation_motif)
        <x-alert type="warning" :title="'Dérogation au mode par défaut' . ($financing->derogation_validated_at ? ', validée le ' . $financing->derogation_validated_at->format('d/m/Y H:i') : '')">{{ $financing->derogation_motif }}</x-alert>
    @endif

    <x-card title="Informations">
        <dl class="prima-dl">
            <div><dt>Mode</dt><dd>{{ $fondsPropres ? 'Fonds propres' : 'Crédit-bail' }}</dd></div>
            <div><dt>Étiquette financière</dt><dd>
                @if ($financing->tag === 'gage') <x-badge tone="info">Gage</x-badge>
                @else <x-badge tone="brand">Fonds propres</x-badge>@endif
            </dd></div>
            <div><dt>Commande</dt><dd><a class="text-[#009845] font-semibold hover:underline" href="{{ route('f05.show', $financing->order) }}">{{ $financing->order?->order_number }}</a></dd></div>
            <div><dt>Créé par</dt><dd>{{ $financing->creator?->full_name ?? '—' }} le {{ $financing->created_at->format('d/m/Y') }}</dd></div>
        </dl>
    </x-card>

    <x-card title="Étapes">
        <dl class="prima-dl">
            @if ($fondsPropres)
                <div><dt>1. Référence J@DE</dt><dd class="font-mono">{{ $financing->jade_order_reference ?? '—' }}</dd></div>
                <div><dt>2. Pro forma validée DCGFL</dt><dd>
                    @if ($financing->pro_forma_invoice_path) <x-badge tone="success">Fournie</x-badge>
                    @else <x-badge tone="neutral">Non fournie</x-badge>@endif
                </dd></div>
                @if ($statut === 'approved')
                    <div><dt>3. Transmission DL/Achats</dt><dd>
                        @if ($financing->dossier_transmitted_at)
                            <x-badge tone="success">Transmis le {{ $financing->dossier_transmitted_at->format('d/m/Y') }}</x-badge>
                        @else <x-badge tone="warning">En attente</x-badge>@endif
                    </dd></div>
                @endif
            @else
                <div><dt>1. Mail envoyé à la banque</dt><dd>{{ optional($financing->bank_mail_sent_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>2. Contrat reçu</dt><dd>{{ optional($financing->contract_received_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>3. Signé SODECI</dt><dd>{{ optional($financing->contract_signed_sodeci_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>4. Signé banque</dt><dd>{{ optional($financing->contract_signed_bank_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>5. N° de contrat</dt><dd class="font-mono">{{ $financing->contract_number ?? '—' }}</dd></div>
                <div><dt>6. Bon de financement</dt><dd class="font-mono">{{ $financing->financing_bond_number ?? '—' }}</dd></div>
                <div><dt>Date du bon</dt><dd>{{ optional($financing->financing_bond_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>7. Début du retrait</dt><dd>{{ optional($financing->withdrawal_start_date)?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Durée</dt><dd>{{ $financing->financing_duration_months ? $financing->financing_duration_months . ' mois' : '—' }}</dd></div>
                <div><dt>8. Fin théorique</dt><dd class="font-semibold">{{ $theoreticalEndDate?->format('d/m/Y') ?? '—' }}</dd></div>
            @endif
            <div><dt>Clôture</dt><dd>
                @if ($isReadyForClosure) <x-badge tone="success">Possible</x-badge>
                @else <x-badge tone="warning">Dossier incomplet</x-badge>@endif
            </dd></div>
        </dl>
    </x-card>
</div>

@if ($statut === 'pending_validator_dfc')
    @role('validateur_dfc|admin_sodeci')
        <x-modal id="rejeter-financement" title="Rejeter le mode de financement" subtitle="Le dossier sera bloqué.">
            <form id="form-rejeter-financement" method="POST" action="{{ route('f06.reject', $financing) }}">
                @csrf
                <x-textarea name="rejection_reason" label="Motif du rejet" required rows="3" maxlength="2000" />
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Annuler</x-btn>
                <x-btn variant="danger" type="submit" form="form-rejeter-financement">Confirmer le rejet</x-btn>
            </x-slot>
        </x-modal>
    @endrole
@endif
@endsection
