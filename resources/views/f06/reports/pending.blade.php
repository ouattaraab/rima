@extends('layouts.app')

@section('title', 'Contrats en attente')
@section('header', 'Financement')

@section('content')
<x-page-header title="Contrats en attente" description="Crédits-bails avec une signature ou un bon de financement manquant." :back="route('f06.index')" />

@if ($financings->isEmpty())
    <x-empty-state title="Aucun contrat en attente" description="Tous les crédits-bails sont complets." icon="checkmark-circle-02" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Commande</th>
                <th>Banque</th>
                <th>Contrat reçu</th>
                <th>Signature SODECI</th>
                <th>Signature banque</th>
                <th>Bon de financement</th>
                <th>Étape en cours</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($financings as $f)
                @php
                    if (! $f->contract_signed_sodeci_date) $step = 'Signature SODECI';
                    elseif (! $f->contract_signed_bank_date) $step = 'Retour banque';
                    elseif (! $f->financing_bond_number) $step = 'Bon de financement';
                    else $step = 'Complet';
                @endphp
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ $f->order?->order_number ?? '—' }}</td>
                    <td>{{ $f->bank?->name ?? '—' }}</td>
                    <td>{{ optional($f->contract_received_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ optional($f->contract_signed_sodeci_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ optional($f->contract_signed_bank_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $f->financing_bond_number ?? '—' }}</td>
                    <td><x-badge tone="warning">{{ $step }}</x-badge></td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f06.show', $f)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($financings->hasPages())
            <x-slot name="footer">{{ $financings->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
