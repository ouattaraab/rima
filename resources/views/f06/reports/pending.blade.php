@extends('layouts.app')

@section('title', 'Contrats en attente')
@section('header', 'Financement')

@section('content')
<x-page-header
    title="Contrats en attente de signature ou de retour banque"
    description="CDC F06 §États et reporting — crédit-bails dont une étape (signature SODECI, signature banque, bon financement) est en cours."
    back="{{ route('f06.index') }}" />

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Commande</th>
                <th class="px-4 py-2 text-left">Banque</th>
                <th class="px-4 py-2 text-left">Contrat reçu</th>
                <th class="px-4 py-2 text-left">Signature SODECI</th>
                <th class="px-4 py-2 text-left">Signature banque</th>
                <th class="px-4 py-2 text-left">Bon financement</th>
                <th class="px-4 py-2 text-left">Étape en cours</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($financings as $f)
                @php
                    if (!$f->contract_signed_sodeci_date) $step = 'Signature SODECI';
                    elseif (!$f->contract_signed_bank_date) $step = 'Retour banque';
                    elseif (!$f->financing_bond_number) $step = 'Bon financement';
                    else $step = 'Complet';
                @endphp
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono">{{ $f->order?->order_number ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $f->bank?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($f->contract_received_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($f->contract_signed_sodeci_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($f->contract_signed_bank_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $f->financing_bond_number ?? '—' }}</td>
                    <td class="px-4 py-2"><x-badge tone="warning">{{ $step }}</x-badge></td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f06.show', $f) }}">Ouvrir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-0"><x-empty-state title="Aucun contrat en attente" description="Tous les crédit-bails sont complets." icon="check-circle" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $financings->links() }}</div>
@endsection
