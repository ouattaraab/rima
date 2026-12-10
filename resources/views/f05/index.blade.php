@extends('layouts.app')

@section('title', 'Lettres de commande')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header title="Lettres de commande" description="Création, versions et signature des lettres de commande.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="file-01" :href="route('f05.reports.registry')">Registre</x-btn>
        <x-btn variant="secondary" icon="clock-01" :href="route('f05.reports.late')">Retards</x-btn>
        <x-btn variant="secondary" icon="hourglass" :href="route('f05.reports.pending')">Restant à commander</x-btn>
        @can('order.manage')
            <x-btn icon="plus-sign" :href="route('f05.create')">Nouvelle commande</x-btn>
        @endcan
    </x-slot>
</x-page-header>

@php
    // Statut technique → libellé affiché et couleur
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
            <option value="{{ $s }}" @selected($status === $s)>{{ $statuts[$s][0] ?? $s }}</option>
        @endforeach
    </select>
</x-filters>

@if ($orders->isEmpty())
    <x-empty-state title="Aucune commande"
        :description="$status ? 'Aucune commande ne correspond à ce statut.' : 'Créez une commande à partir d\'un sourcing validé.'"
        icon="invoice-01"
        :actionLabel="auth()->user()->can('order.manage') ? 'Nouvelle commande' : null"
        :actionHref="auth()->user()->can('order.manage') ? route('f05.create') : null" />
@else
    <x-table>
        <thead>
            <tr>
                <th>N°</th>
                <th>Concessionnaire</th>
                <th>Financement</th>
                <th class="num">Lignes</th>
                <th class="num">Total TTC (FCFA)</th>
                <th>Statut</th>
                <th>Version</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                @php [$libelle, $ton] = $statuts[$order->status] ?? [$order->status, 'neutral']; @endphp
                <tr>
                    <td class="font-semibold whitespace-nowrap">{{ $order->order_number }}</td>
                    <td>{{ $order->dealer_id ?? '—' }}</td>
                    <td>{{ $order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</td>
                    <td class="num">{{ $order->lines_count }}</td>
                    <td class="num">{{ number_format((float) ($order->total_amount_ttc ?? 0), 0, ',', ' ') }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>v{{ $order->current_version }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f05.show', $order)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($orders->hasPages())
            <x-slot name="footer">{{ $orders->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
