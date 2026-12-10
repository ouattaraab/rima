@extends('layouts.app')

@section('title', 'Suivi financements par banque')
@section('header', 'Financement')

@section('content')
<x-page-header
    title="Suivi des financements par banque"
    description="CDC F06 §États et reporting — répartition crédit-bail par banque, étapes en attente."
    back="{{ route('f06.index') }}">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" href="{{ route('f06.reports.byBank.export') }}">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<div class="mb-8">
    <x-section-title title="Agrégé par banque" />
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-[13px]">
            <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
                <tr>
                    <th class="px-4 py-2 text-left">Banque</th>
                    <th class="px-4 py-2 text-right">Financements</th>
                    <th class="px-4 py-2 text-right">Montant TTC FCFA</th>
                    <th class="px-4 py-2 text-right">Signature SODECI en attente</th>
                    <th class="px-4 py-2 text-right">Signature banque en attente</th>
                    <th class="px-4 py-2 text-right">Bon financement manquant</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-2 font-medium">{{ $r->bank_name }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->financings_count }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format((float) $r->total_amount_ttc, 0, ',', ' ') }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->pending_sodeci_sign > 0 ? '⚠ ' . $r->pending_sodeci_sign : 0 }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->pending_bank_sign > 0 ? '⚠ ' . $r->pending_bank_sign : 0 }}</td>
                        <td class="px-4 py-2 text-right">{{ $r->pending_bond > 0 ? '⚠ ' . $r->pending_bond : 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-0"><x-empty-state title="Aucun financement crédit-bail" description="Aucune banque n'est encore impliquée." icon="bank" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<x-section-title title="Détail des financements crédit-bail" />
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
        <thead class="bg-slate-50/50 text-[11px] text-slate-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-2 text-left">Commande</th>
                <th class="px-4 py-2 text-left">Banque</th>
                <th class="px-4 py-2 text-left">Contrat n°</th>
                <th class="px-4 py-2 text-left">Signature SODECI</th>
                <th class="px-4 py-2 text-left">Signature banque</th>
                <th class="px-4 py-2 text-left">Bon financement</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($financings as $f)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-4 py-2 font-mono">{{ $f->order?->order_number ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $f->bank?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $f->contract_number ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($f->contract_signed_sodeci_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ optional($f->contract_signed_bank_date)->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $f->financing_bond_number ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">
                        <a class="text-[12px] text-[#2DB56B] hover:underline" href="{{ route('f06.show', $f) }}">Ouvrir</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $financings->links() }}</div>
@endsection
