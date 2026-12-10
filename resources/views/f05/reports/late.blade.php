@extends('layouts.app')

@section('title', 'Commandes en retard de livraison')
@section('header', 'Lettres de commande')

@section('content')
<x-page-header
    title="Commandes en retard de livraison"
    description="CT-F05-05 — commandes dont la date de livraison annoncée est dépassée."
    back="{{ route('f05.index') }}" />

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Numéro</th>
                <th class="px-4 py-2 text-left">Statut</th>
                <th class="px-4 py-2 text-right">Lignes</th>
                <th class="px-4 py-2 text-right">Montant HT FCFA</th>
                <th class="px-4 py-2 text-left">Date envoi</th>
                <th class="px-4 py-2 text-left">Livraison cible</th>
                <th class="px-4 py-2 text-right">Retard (j)</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $o)
                @php $late = $o->expected_delivery_date ? (int) $o->expected_delivery_date->diffInDays(now()) : 0; @endphp
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono">{{ $o->order_number }}</td>
                    <td class="px-4 py-2">
                        @if ($o->status === 'sent') <x-badge tone="brand">Envoyée</x-badge>
                        @elseif ($o->status === 'ack_received') <x-badge tone="brand">AR reçu</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">{{ $o->lines_count }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format((float) $o->total_amount_ht, 0, ',', ' ') }}</td>
                    <td class="px-4 py-2">{{ optional($o->sent_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($o->expected_delivery_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2 text-right"><strong class="text-rose-600">+{{ $late }}</strong></td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f05.show', $o) }}">Ouvrir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-0"><x-empty-state title="Aucun retard" description="Aucune commande n'est en retard de livraison. Tout est sous contrôle." icon="shield-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $orders->links() }}</div>
@endsection
