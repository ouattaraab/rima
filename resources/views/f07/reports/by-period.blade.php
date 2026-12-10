@extends('layouts.app')
@section('title', 'Véhicules réceptionnés')
@section('header', 'Réception conformité')
@section('content')

<x-page-header title="Véhicules réceptionnés" :description="$total.' véhicule(s) réceptionné(s) sur la période.'" :back="route('f07.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f07.reports.by-period.export', compact('from','to'))">Exporter en CSV</x-btn>
    </x-slot>
</x-page-header>

<x-filters search="order_id" searchPlaceholder="Identifiant de commande" :keys="['from','to']">
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Du <input type="date" name="from" value="{{ $from }}"></label>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Au <input type="date" name="to" value="{{ $to }}"></label>
</x-filters>

@if($deliveries->isEmpty())
    <x-empty-state title="Aucune réception" description="Aucun véhicule réceptionné sur la période choisie." icon="truck" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Date</th><th>Châssis</th><th>Immatriculation</th><th>Modèle</th><th>Commande</th><th>N° BL</th><th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($deliveries as $d)
                <tr>
                    <td class="whitespace-nowrap">{{ optional($d->delivery_date)->format('d/m/Y') }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $d->chassis_number }}</td>
                    <td class="whitespace-nowrap">{{ $d->final_plate ?: $d->provisional_plate ?: '—' }}</td>
                    <td>{{ $d->programLine?->budgeted_model_label }}</td>
                    <td class="whitespace-nowrap">{{ $d->programLine?->orderLine?->order?->order_number ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $d->delivery_bl_number }}</td>
                    <td><x-badge tone="success">{{ $d->vehicle?->current_status ?: $d->vehicle?->status ?: 'Disponible' }}</x-badge></td>
                </tr>
            @endforeach
        </tbody>
        @if($deliveries->hasPages())
            <x-slot name="footer">{{ $deliveries->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
