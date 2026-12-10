@extends('layouts.app')

@section('title', $order->order_number)
@section('header', 'Lettres de commande')

@section('content')
<x-page-header
    title="{{ $order->order_number }}"
    description="Concessionnaire {{ $order->dealer_id }} · {{ $order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}"
    back="{{ route('f05.index') }}">
    <x-slot name="actions">
        @if ($order->status === 'draft')
            @can('order.manage')
                <x-btn variant="secondary" icon="edit-02" href="{{ route('f05.edit', $order) }}">Modifier</x-btn>
                @if (is_null($order->dcgfl_signed_at))
                    <form method="POST" action="{{ route('f05.submitDcgfl', $order) }}" class="inline">
                        @csrf
                        <x-btn variant="secondary" icon="send-01" type="submit">Soumettre à la DCGFL</x-btn>
                    </form>
                @else
                    <x-btn icon="mail-01" href="{{ route('f05.send.form', $order) }}">Envoyer</x-btn>
                @endif
            @endcan
        @elseif ($order->status === 'pending_dcgfl_signature')
            @can('order.sign')
                <form method="POST" action="{{ route('f05.dcgflSign', $order) }}" class="inline">
                    @csrf
                    <x-btn icon="pen-tool-02" type="submit">Signer pro forma (DCGFL)</x-btn>
                </form>
            @endcan
        @elseif ($order->status === 'sent')
            @can('order.manage')
                <x-btn icon="checkmark-circle-02" href="{{ route('f05.ack.form', $order) }}">Accuser réception</x-btn>
            @endcan
        @endif
    </x-slot>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="p-6">
            <x-section-title title="Lignes" />
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/50">
                        <tr>
                            <th class="px-3 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Ligne programme</th>
                            <th class="px-3 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Modèle</th>
                            <th class="px-3 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">PU HT</th>
                            <th class="px-3 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Qté / Qté F04</th>
                            <th class="px-3 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Total HT</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->lines as $line)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-3 py-3 text-[13px] text-slate-700">{{ $line->programLine?->equipment_code ?? '—' }}</td>
                            <td class="px-3 py-3 text-[12px] font-mono text-slate-700 border-l border-slate-100">{{ $line->model_code }}</td>
                            <td class="px-3 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $line->retained_price, 0, ',', ' ') }}</td>
                            <td class="px-3 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $line->quantity }} / <span class="text-slate-400">{{ $line->validated_quantity_at_order ?? '—' }}</span></td>
                            <td class="px-3 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) $line->retained_price * (int) $line->quantity, 0, ',', ' ') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50/50">
                        <tr><td colspan="4" class="px-3 py-2.5 text-right text-[12px] font-semibold text-slate-900 uppercase tracking-wide">Total HT</td>
                            <td class="px-3 py-2.5 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ number_format((float) $order->total_amount_ht, 0, ',', ' ') }} FCFA</td></tr>
                        <tr><td colspan="4" class="px-3 py-2.5 text-right text-[12px] font-semibold text-slate-900 uppercase tracking-wide">Total TTC</td>
                            <td class="px-3 py-2.5 text-right text-[13px] font-semibold text-slate-900 border-l border-slate-100">{{ number_format((float) $order->total_amount_ttc, 0, ',', ' ') }} FCFA</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <x-section-title title="Versions ({{ $order->versions->count() }})" class="mb-0 px-0" />
                @can('order.manage')
                @php $currentVersion = $order->versions->firstWhere('version_number', $order->current_version); @endphp
                @if ($currentVersion)
                <form method="POST" action="{{ route('f05.versions.regenerate', [$order, $currentVersion]) }}" class="inline">
                    @csrf
                    <input type="hidden" name="motif" value="Régénération manuelle" />
                    <button type="submit" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Regénérer</button>
                </form>
                @endif
                @endcan
            </div>
            <div class="space-y-2">
                @forelse ($order->versions as $version)
                <div class="p-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[13px] font-semibold text-slate-900">v{{ $version->version_number }} <span class="text-slate-500 font-normal">{{ $version->is_modificatrice ? '(modificatrice)' : '(initiale)' }}</span></div>
                        <div class="text-[11px] text-slate-500">Générée le {{ $version->created_at->format('d/m/Y H:i') }}
                            @if ($version->signed_at) · Signée le {{ $version->signed_at->format('d/m/Y') }} par {{ $version->signed_by }} @endif
                        </div>
                        @if ($version->modification_motif)
                            <div class="text-[11px] text-amber-600 mt-1">Motif : {{ $version->modification_motif }}</div>
                        @endif
                    </div>
                    <div class="flex items-center gap-3 shrink-0 text-[12px]">
                        @if ($version->pdf_path)<a href="{{ route('f05.versions.download', [$order, $version->id, 'pdf']) }}" class="text-slate-500 hover:text-[#2DB56B] underline">PDF</a>@endif
                        @if ($version->word_path)<a href="{{ route('f05.versions.download', [$order, $version->id, 'word']) }}" class="text-slate-500 hover:text-[#2DB56B] underline">Word</a>@endif
                        @if ($version->signed_version_path)
                            <a href="{{ route('f05.versions.download', [$order, $version->id, 'signed']) }}" class="text-emerald-600 hover:underline">PDF signé</a>
                        @else
                            @can('order.sign')
                            <a href="{{ route('f05.versions.uploadSigned.form', [$order, $version]) }}" class="text-amber-600 hover:underline">Uploader signé</a>
                            @endcan
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-[13px] text-slate-500">Aucune version générée.</p>
                @endforelse
            </div>
        </div>

        <div class="p-6">
            <x-section-title title="Pièces jointes ({{ $order->attachments->count() }})" />
            @forelse ($order->attachments as $att)
                <div class="text-[13px] text-slate-700">{{ $att->type }} — {{ $att->original_name }}</div>
            @empty
                <p class="text-[13px] text-slate-500">Aucune pièce jointe.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-6">
        <div class="p-6">
            <x-section-title title="Informations" />
            <dl class="text-[13px] space-y-3">
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Statut</dt>
                     <dd>
                        @if ($order->status === 'draft') <x-badge tone="warning">Brouillon</x-badge>
                        @elseif ($order->status === 'pending_dcgfl_signature') <x-badge tone="info">Attente signature DCGFL</x-badge>
                        @elseif ($order->status === 'sent') <x-badge tone="brand">Envoyée</x-badge>
                        @elseif ($order->status === 'ack_received') <x-badge tone="brand">AR reçu</x-badge>
                        @elseif ($order->status === 'delivered') <x-badge tone="success">Livrée</x-badge>
                        @elseif ($order->status === 'cancelled') <x-badge tone="danger">Annulée</x-badge>
                        @endif
                     </dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Version courante</dt>
                     <dd class="text-slate-700">v{{ $order->current_version }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Signature DCGFL pro forma</dt>
                     <dd class="text-slate-700">{{ optional($order->dcgfl_signed_at)->format('d/m/Y') ?? '— à signer' }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Date d'envoi</dt>
                     <dd class="text-slate-700">{{ optional($order->sent_date)->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Accusé reçu</dt>
                     <dd class="text-slate-700">{{ optional($order->ack_received_date)->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Livraison attendue</dt>
                     <dd class="text-slate-700">{{ optional($order->expected_delivery_date)->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Créée par</dt>
                     <dd class="text-slate-700">{{ $order->creator?->name ?? '—' }} le {{ $order->created_at->format('d/m/Y') }}</dd></div>
            </dl>
        </div>

        <div class="p-6">
            <x-section-title title="Aperçu" />
            <a href="{{ route('f05.preview', $order) }}" target="_blank" class="inline-flex items-center gap-2 text-[13px] text-[#2DB56B] hover:underline">
                <x-icon name="view" size="sm" /> Ouvrir l'aperçu HTML
            </a>
        </div>

        @if (!in_array($order->status, ['cancelled', 'delivered']))
            @can('order.manage')
            <div class="border border-rose-200 p-6">
                <x-section-title title="Annuler la commande" />
                <form method="POST" action="{{ route('f05.cancel', $order) }}" onsubmit="return confirm('Confirmer l\'annulation de la commande ?');">
                    @csrf
                    <x-textarea name="motif" required rows="2" placeholder="Motif de l'annulation" class="mb-3" />
                    <x-btn variant="danger" type="submit" size="sm" icon="cancel-01" class="w-full">Annuler la commande</x-btn>
                </form>
            </div>
            @endcan
        @endif
    </div>
</div>
@endsection
