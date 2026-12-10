@extends('layouts.app')

@section('title', 'Suivi des financements par banque')
@section('header', 'Financement')

@section('content')
<x-page-header title="Financements par banque" description="Répartition des crédits-bails et étapes en attente." :back="route('f06.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f06.reports.byBank.export')">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<div class="space-y-4">
    @if ($rows->isEmpty())
        <x-empty-state title="Aucun financement en crédit-bail" description="Aucune banque n'est encore impliquée." icon="building-03" />
    @else
        <h3 class="font-heading text-[15px] font-bold text-slate-900">Synthèse par banque</h3>
        <x-table>
            <thead>
                <tr>
                    <th>Banque</th>
                    <th class="num">Financements</th>
                    <th class="num">Montant TTC (FCFA)</th>
                    <th class="num">Signature SODECI en attente</th>
                    <th class="num">Signature banque en attente</th>
                    <th class="num">Bon manquant</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td class="font-semibold">{{ $r->bank_name }}</td>
                        <td class="num">{{ $r->financings_count }}</td>
                        <td class="num">{{ number_format((float) $r->total_amount_ttc, 0, ',', ' ') }}</td>
                        @foreach ([$r->pending_sodeci_sign, $r->pending_bank_sign, $r->pending_bond] as $attente)
                            <td class="num">@if ($attente > 0)<x-badge tone="warning">{{ $attente }}</x-badge>@else 0 @endif</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    @if ($financings->isNotEmpty())
        <h3 class="font-heading text-[15px] font-bold text-slate-900">Détail des crédits-bails</h3>
        <x-table>
            <thead>
                <tr>
                    <th>Commande</th>
                    <th>Banque</th>
                    <th>N° de contrat</th>
                    <th>Signature SODECI</th>
                    <th>Signature banque</th>
                    <th>Bon de financement</th>
                    <th class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($financings as $f)
                    <tr>
                        <td class="font-mono whitespace-nowrap">{{ $f->order?->order_number ?? '—' }}</td>
                        <td>{{ $f->bank?->name ?? '—' }}</td>
                        <td>{{ $f->contract_number ?? '—' }}</td>
                        <td>{{ optional($f->contract_signed_sodeci_date)->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ optional($f->contract_signed_bank_date)->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $f->financing_bond_number ?? '—' }}</td>
                        <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f06.show', $f)">Ouvrir</x-btn></td>
                    </tr>
                @endforeach
            </tbody>
            @if ($financings->hasPages())
                <x-slot name="footer">{{ $financings->links() }}</x-slot>
            @endif
        </x-table>
    @endif
</div>
@endsection
