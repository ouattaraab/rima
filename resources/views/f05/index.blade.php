@extends('layouts.app')

@section('title', 'Lettres de commande')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header title="Lettres de commande" description="Création, versioning et signature des lettres de commande.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="document-01" href="{{ route('f05.reports.registry') }}">Registre</x-btn>
        <x-btn variant="secondary" icon="clock-01" href="{{ route('f05.reports.late') }}">Retards</x-btn>
        <x-btn variant="secondary" icon="archive" href="{{ route('f05.reports.pending') }}">Restants</x-btn>
        @can('order.manage')
            <x-btn icon="plus-sign" href="{{ route('f05.create') }}">Nouvelle commande</x-btn>
        @endcan
    </x-slot>
</x-page-header>

<form method="GET" class="border-b border-slate-200 pb-4 mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <select name="status" class="filter-input flex-1 min-w-0" onchange="this.form.submit()">
            <option value="">Statut : Tous</option>
            @foreach (\App\Domain\Incorporation\Models\Order::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
            @endforeach
        </select>
        <x-btn type="submit" size="sm">Filtrer</x-btn>
        @if($status)
            <a href="{{ route('f05.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Réinitialiser</a>
        @endif
    </div>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">N°</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Concessionnaire</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Financement</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Lignes</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Total TTC (FCFA)</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Version</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $order)
            <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="whitespace-nowrap px-5 py-3 text-sm font-medium text-slate-900">{{ $order->order_number }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $order->dealer_id }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $order->financing_mode === 'credit_bail' ? 'Crédit-bail' : 'Fonds propres' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $order->lines_count }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) ($order->total_amount_ttc ?? 0), 0, ',', ' ') }}</td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @php
                        $tone = match($order->status) {
                            'draft' => 'draft',
                            'sent' => 'info',
                            'ack_received' => 'indigo',
                            'delivered' => 'brand',
                            'cancelled' => 'danger',
                            default => 'neutral',
                        };
                        $label = match($order->status) {
                            'draft' => 'Brouillon',
                            'sent' => 'Envoyée',
                            'ack_received' => 'Accusée',
                            'delivered' => 'Livrée',
                            'cancelled' => 'Annulée',
                            default => $order->status,
                        };
                    @endphp
                    <x-badge :tone="$tone">{{ $label }}</x-badge>
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">v{{ $order->current_version }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                    <a href="{{ route('f05.show', $order) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Ouvrir</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="p-0">
                <x-empty-state title="Aucune commande"
                    description="Créez une commande à partir d'un sourcing validé."
                    icon="invoice-01"
                    @can('order.manage') actionLabel="Nouvelle commande" :actionHref="route('f05.create')" @endcan />
            </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($orders->hasPages())
<div class="border-t border-slate-200 px-5 py-3">
    {{ $orders->links() }}
</div>
@endif
@endsection
