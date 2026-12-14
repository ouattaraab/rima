@extends('layouts.app')

@section('title', $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
@php
    $statuts = [
        'draft' => ['Brouillon', 'draft'],
        'pending_dcgfl_signature' => ['Signature DCGFL attendue', 'warning'],
        'sent' => ['Envoyée', 'info'],
        'ack_received' => ['Accusé reçu', 'brand'],
        'delivered' => ['Livrée', 'success'],
        'cancelled' => ['Annulée', 'danger'],
    ];
    [$libelle, $ton] = $statuts[$order->status] ?? [$order->status, 'neutral'];
    $currentVersion = $order->versions->firstWhere('version_number', $order->current_version);
    $creditBail = $order->financing_mode === 'credit_bail';
    $financement = $order->financing;
    $financementACreer = (! $financement || $financement->approval_status === 'rejected')
        && in_array($order->status, ['draft', 'pending_dcgfl_signature', 'sent', 'ack_received'], true);
    $annulable = ! in_array($order->status, ['cancelled', 'delivered']);

    $attendu = match (true) {
        $order->status === 'draft' && is_null($order->dcgfl_signed_at) => 'Soumettre la pro forma à la signature de la DCGFL.',
        $order->status === 'draft' && empty($currentVersion?->signed_version_path) => 'Joindre la version signée de la lettre avant l\'envoi.',
        $order->status === 'draft' && $creditBail && $financement?->approval_status !== 'approved' => 'Obtenir l\'approbation du financement en crédit-bail avant l\'envoi.',
        $order->status === 'draft' => 'Envoyer la commande au concessionnaire.',
        $order->status === 'pending_dcgfl_signature' => 'Signature de la pro forma par la DCGFL.',
        $order->status === 'sent' => 'Enregistrer l\'accusé de réception du concessionnaire.',
        $order->status === 'ack_received' => 'Attendre la livraison des véhicules.',
        default => 'Aucune.',
    };
@endphp

<x-page-header
    :title="$order->order_number"
    :description="'Concessionnaire : ' . ($order->dealer_name ?? 'non renseigné') . ' · ' . ($creditBail ? 'Crédit-bail' : 'Fonds propres')"
    :back="route('f05.index')">
    <x-slot name="actions">
        @if ($annulable)
            @can('order.manage')
                <x-btn variant="danger-outline" icon="cancel-01" data-modal-open="annuler-commande">Annuler la commande</x-btn>
            @endcan
        @endif
        <x-btn variant="secondary" icon="view" :href="route('f05.preview', $order)" target="_blank">Aperçu</x-btn>
        @if ($financement)
            @can('financing.view')
                <x-btn variant="secondary" icon="wallet-01" :href="route('f06.show', $financement)">Financement</x-btn>
            @endcan
        @endif
        @if ($financementACreer)
            @can('financing.manage')
                <x-btn variant="secondary" icon="wallet-01" :href="route('f06.create', ['order_id' => $order->id])">Créer le financement</x-btn>
            @endcan
        @endif
        @if ($order->status === 'draft')
            @can('order.manage')
                <x-btn variant="secondary" icon="edit-02" :href="route('f05.edit', $order)">Modifier</x-btn>
                @if (is_null($order->dcgfl_signed_at))
                    <form method="POST" action="{{ route('f05.submitDcgfl', $order) }}" class="inline"
                          data-confirm="La DCGFL sera notifiée pour signer la pro forma." data-confirm-title="Soumettre à la DCGFL ?" data-confirm-label="Soumettre">
                        @csrf
                        <x-btn icon="mail-01" type="submit">Soumettre à la DCGFL</x-btn>
                    </form>
                @else
                    <x-btn icon="mail-01" :href="route('f05.send.form', $order)">Envoyer</x-btn>
                @endif
            @endcan
        @elseif ($order->status === 'pending_dcgfl_signature')
            @can('order.sign')
                <form method="POST" action="{{ route('f05.dcgflSign', $order) }}" class="inline"
                      data-confirm="La pro forma sera signée au nom de la DCGFL à la date du jour." data-confirm-title="Signer la pro forma ?" data-confirm-label="Signer">
                    @csrf
                    <x-btn icon="signature" type="submit">Signer la pro forma</x-btn>
                </form>
            @endcan
        @elseif ($order->status === 'sent')
            @can('order.manage')
                <x-btn icon="checkmark-circle-02" :href="route('f05.ack.form', $order)">Accuser réception</x-btn>
            @endcan
        @endif
    </x-slot>
</x-page-header>

<div class="space-y-4">
    <div class="prima-card flex flex-wrap items-center gap-3 px-4 py-3">
        <x-badge :tone="$ton">{{ $libelle }}</x-badge>
        <p class="text-[13px] text-slate-700">Action attendue : <strong class="text-slate-900">{{ $attendu }}</strong></p>
    </div>

    @if ($errors->any())
        <x-alert type="danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</x-alert>
    @endif

    <x-card title="Informations">
        <dl class="prima-dl">
            <div><dt>Version courante</dt><dd>v{{ $order->current_version }}</dd></div>
            <div><dt>Signature DCGFL de la pro forma</dt><dd>{{ optional($order->dcgfl_signed_at)->format('d/m/Y') ?? 'À signer' }}</dd></div>
            <div><dt>Date d'envoi</dt><dd>{{ optional($order->sent_date)->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Accusé reçu</dt><dd>{{ optional($order->ack_received_date)->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Livraison attendue</dt><dd>{{ optional($order->expected_delivery_date)->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Créée par</dt><dd>{{ $order->creator?->full_name ?? '—' }} le {{ $order->created_at->format('d/m/Y') }}</dd></div>
        </dl>
    </x-card>

    <h3 class="font-heading text-[15px] font-bold text-slate-900">Lignes</h3>
    <x-table>
        <thead>
            <tr>
                <th>Ligne programme</th>
                <th>Modèle</th>
                <th class="num">PU HT (FCFA)</th>
                <th class="num">Quantité / validée</th>
                <th class="num">Total HT (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $line)
                <tr>
                    <td>{{ $line->programLine?->equipment_code ?? '—' }}</td>
                    <td class="font-mono">{{ $line->model_code }}</td>
                    <td class="num">{{ number_format((float) $line->retained_price, 0, ',', ' ') }}</td>
                    <td class="num">{{ $line->quantity }} / {{ $line->validated_quantity_at_order ?? '—' }}</td>
                    <td class="num">{{ number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
        <x-slot name="footer">
            <span class="text-[13px] text-slate-600">Total HT : <strong class="text-slate-900">{{ number_format((float) $order->total_amount_ht, 0, ',', ' ') }} FCFA</strong></span>
            <span class="text-[13px] text-slate-600">Total TTC : <strong class="text-slate-900">{{ number_format((float) $order->total_amount_ttc, 0, ',', ' ') }} FCFA</strong></span>
        </x-slot>
    </x-table>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 items-start">
        <x-card :title="'Versions (' . $order->versions->count() . ')'" class="lg:col-span-2">
            @can('order.manage')
                @if ($currentVersion)
                    <x-slot name="actions">
                        <form method="POST" action="{{ route('f05.versions.regenerate', [$order, $currentVersion]) }}"
                              data-confirm="Les fichiers PDF et Word seront produits à nouveau. Après envoi, une version modificatrice est créée." data-confirm-title="Régénérer la lettre ?" data-confirm-label="Régénérer">
                            @csrf
                            <input type="hidden" name="motif" value="Régénération manuelle" />
                            <x-btn type="submit" size="sm" variant="outline" icon="refresh">Régénérer</x-btn>
                        </form>
                    </x-slot>
                @endif
            @endcan
            <div class="space-y-2">
                @forelse ($order->versions as $version)
                    <div class="rounded-md bg-white p-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[13px] font-semibold text-slate-900">v{{ $version->version_number }} <span class="text-slate-500 font-normal">{{ $version->is_modificatrice ? '(modificatrice)' : '(initiale)' }}</span></div>
                            <div class="text-[12px] text-slate-500">Générée le {{ $version->created_at->format('d/m/Y H:i') }}
                                @if ($version->signed_at) · Signée le {{ $version->signed_at->format('d/m/Y') }} par {{ $version->signer?->full_name ?? '—' }} @endif
                            </div>
                            @if ($version->modification_motif)
                                <div class="text-[12px] text-amber-700 mt-1">Motif : {{ $version->modification_motif }}</div>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($version->pdf_path)<x-btn size="sm" variant="outline" icon="download-02" :href="route('f05.versions.download', [$order, $version->id, 'pdf'])">PDF</x-btn>@endif
                            @if ($version->word_path)<x-btn size="sm" variant="outline" icon="download-02" :href="route('f05.versions.download', [$order, $version->id, 'word'])">Word</x-btn>@endif
                            @if ($version->signed_version_path)
                                <x-btn size="sm" variant="secondary" icon="checkmark-circle-02" :href="route('f05.versions.download', [$order, $version->id, 'signed'])">PDF signé</x-btn>
                            @else
                                @can('order.sign')
                                    <x-btn size="sm" variant="secondary" icon="upload-02" :href="route('f05.versions.uploadSigned.form', [$order, $version])">Joindre le signé</x-btn>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-[13px] text-slate-500">Aucune version générée.</p>
                @endforelse
            </div>
        </x-card>

        <x-card :title="'Pièces jointes (' . $order->attachments->count() . ')'">
            @forelse ($order->attachments as $att)
                <div class="text-[13px] text-slate-700 break-all">{{ $att->type === 'accuse_reception' ? 'Accusé de réception' : ucfirst(str_replace('_', ' ', $att->type)) }} — {{ $att->original_name }}</div>
            @empty
                <p class="text-[13px] text-slate-500">Aucune pièce jointe.</p>
            @endforelse
        </x-card>
    </div>
</div>

@if ($annulable)
    @can('order.manage')
        <x-modal id="annuler-commande" title="Annuler la commande" subtitle="La commande ne pourra plus être envoyée ni modifiée.">
            <form id="form-annuler-commande" method="POST" action="{{ route('f05.cancel', $order) }}">
                @csrf
                <x-textarea name="motif" label="Motif de l'annulation" required rows="3" maxlength="500" />
            </form>
            <x-slot name="footer">
                <x-btn variant="outline" data-modal-close>Retour</x-btn>
                <x-btn variant="danger" type="submit" form="form-annuler-commande">Annuler la commande</x-btn>
            </x-slot>
        </x-modal>
    @endcan
@endif
@endsection
