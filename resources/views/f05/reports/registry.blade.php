@extends('layouts.app')

@section('title', 'Registre des lettres de commande')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header
    title="Registre des lettres de commande"
    description="CDC F05 §États et reporting — numéro, version, concessionnaire, montant, dates."
    back="{{ route('f05.index') }}">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" href="{{ route('f05.reports.registry.export', request()->query()) }}">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<form method="GET" class="mb-5 flex items-end gap-3">
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Statut</label>
        <select name="status" class="px-3 py-2 border border-slate-200 text-[13px] bg-white">
            <option value="">Tous</option>
            @foreach (\App\Domain\Incorporation\Models\Order::STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <x-btn type="submit" variant="secondary">Filtrer</x-btn>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Numéro</th>
                <th class="px-4 py-2 text-left">Version</th>
                <th class="px-4 py-2 text-left">Statut</th>
                <th class="px-4 py-2 text-left">Financement</th>
                <th class="px-4 py-2 text-right">Lignes</th>
                <th class="px-4 py-2 text-right">Montant HT FCFA</th>
                <th class="px-4 py-2 text-left">Envoi</th>
                <th class="px-4 py-2 text-left">AR</th>
                <th class="px-4 py-2 text-left">Livraison cible</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $o)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono">{{ $o->order_number }}</td>
                    <td class="px-4 py-2">v{{ $o->current_version }}</td>
                    <td class="px-4 py-2">
                        @if ($o->status === 'draft') <x-badge tone="warning">Brouillon</x-badge>
                        @elseif ($o->status === 'pending_dcgfl_signature') <x-badge tone="info">Attente DCGFL</x-badge>
                        @elseif ($o->status === 'sent') <x-badge tone="brand">Envoyée</x-badge>
                        @elseif ($o->status === 'ack_received') <x-badge tone="brand">AR reçu</x-badge>
                        @elseif ($o->status === 'delivered') <x-badge tone="success">Livrée</x-badge>
                        @elseif ($o->status === 'cancelled') <x-badge tone="danger">Annulée</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-slate-600">{{ $o->financing_mode }}</td>
                    <td class="px-4 py-2 text-right">{{ $o->lines_count }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format((float) $o->total_amount_ht, 0, ',', ' ') }}</td>
                    <td class="px-4 py-2">{{ optional($o->sent_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($o->ack_received_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($o->expected_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f05.show', $o) }}">Ouvrir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="p-0"><x-empty-state title="Aucune commande" description="Aucune lettre de commande n'a été générée." icon="document-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $orders->links() }}</div>
@endsection
