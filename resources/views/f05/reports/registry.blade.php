@extends('layouts.app')

@section('title', 'Registre des lettres de commande')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header title="Registre des lettres de commande" description="Numéros, versions, montants et dates." :back="route('f05.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f05.reports.registry.export', request()->query())">Export CSV</x-btn>
    </x-slot>
</x-page-header>

@php
    $statuts = [
        'draft' => ['Brouillon', 'draft'],
        'pending_dcgfl_signature' => ['Signature DCGFL attendue', 'warning'],
        'sent' => ['Envoyée', 'info'],
        'ack_received' => ['Accusé reçu', 'brand'],
        'delivered' => ['Livrée', 'success'],
        'cancelled' => ['Annulée', 'danger'],
    ];
@endphp

<x-filters :keys="['status']">
    <select name="status" aria-label="Statut">
        <option value="">Statut : tous</option>
        @foreach (\App\Domain\Incorporation\Models\Order::STATUSES as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $statuts[$s][0] ?? $s }}</option>
        @endforeach
    </select>
</x-filters>

@if ($orders->isEmpty())
    <x-empty-state title="Aucune commande"
        :description="request()->filled('status') ? 'Aucune commande ne correspond à ce statut.' : 'Aucune lettre de commande n\'a été générée.'"
        icon="file-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Numéro</th>
                <th>Version</th>
                <th>Statut</th>
                <th>Financement</th>
                <th class="num">Lignes</th>
                <th class="num">Montant HT (FCFA)</th>
                <th>Envoi</th>
                <th>Accusé</th>
                <th>Livraison cible</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $o)
                @php [$libelle, $ton] = $statuts[$o->status] ?? [$o->status, 'neutral']; @endphp
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ $o->order_number }}</td>
                    <td>v{{ $o->current_version }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ $o->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</td>
                    <td class="num">{{ $o->lines_count }}</td>
                    <td class="num">{{ number_format((float) $o->total_amount_ht, 0, ',', ' ') }}</td>
                    <td>{{ optional($o->sent_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ optional($o->ack_received_date)->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ optional($o->expected_delivery_date)->format('d/m/Y') ?? '—' }}</td>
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
