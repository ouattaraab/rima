@extends('layouts.app')

@section('title', 'Commandes en retard de livraison')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header title="Commandes en retard de livraison" description="Commandes dont la date de livraison annoncée est dépassée." :back="route('f05.index')" />

@if ($orders->isEmpty())
    <x-empty-state title="Aucun retard" description="Aucune commande n'est en retard de livraison." icon="checkmark-circle-02" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Numéro</th>
                <th>Statut</th>
                <th class="num">Lignes</th>
                <th class="num">Montant HT (FCFA)</th>
                <th>Date d'envoi</th>
                <th>Livraison cible</th>
                <th class="num">Retard (jours)</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $o)
                @php $late = $o->expected_delivery_date ? (int) $o->expected_delivery_date->diffInDays(now()) : 0; @endphp
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ $o->order_number }}</td>
                    <td>
                        @if ($o->status === 'sent') <x-badge tone="info">Envoyée</x-badge>
                        @elseif ($o->status === 'ack_received') <x-badge tone="brand">Accusé reçu</x-badge>
                        @endif
                    </td>
                    <td class="num">{{ $o->lines_count }}</td>
                    <td class="num">{{ number_format((float) $o->total_amount_ht, 0, ',', ' ') }}</td>
                    <td>{{ optional($o->sent_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ optional($o->expected_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="num"><strong class="text-rose-700">+{{ $late }}</strong></td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f05.show', $o)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($orders->hasPages())
            <x-slot name="footer">{{ $orders->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
