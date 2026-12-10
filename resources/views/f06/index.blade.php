@extends('layouts.app')

@section('title', 'Financement')
@section('header', 'Financement')

@section('content')
<x-page-header title="Financements" description="Suivi fonds propres et crédit-bail par commande.">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-01" href="{{ route('f06.reports.byBank') }}">Par banque</x-btn>
        <x-btn variant="secondary" icon="clock-01" href="{{ route('f06.reports.pending') }}">Contrats en attente</x-btn>
    </x-slot>
</x-page-header>

<x-page-header title="Financement" description="Suivi fonds propres (J@DE) et crédit-bail. Alerte échéance à J-{{ $alertDays }}." />

<form method="GET" class="border-b border-slate-200 pb-4 mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <select name="mode" class="filter-input flex-1 min-w-0" onchange="this.form.submit()">
            <option value="">Mode : Tous</option>
            <option value="funds_own" @selected($mode === 'funds_own')>Fonds propres</option>
            <option value="credit_bail" @selected($mode === 'credit_bail')>Crédit-bail</option>
        </select>
        <x-btn type="submit" size="sm">Filtrer</x-btn>
        @if($mode)
            <a href="{{ route('f06.index') }}" class="text-[12px] text-slate-500 hover:text-slate-900 underline">Réinitialiser</a>
        @endif
    </div>
</form>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Commande</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Mode</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Banque</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Montant TTC</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Début retrait</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Fin théorique</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Dérogation</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($financings as $f)
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="whitespace-nowrap px-5 py-3 text-[12px] font-mono text-slate-900">{{ optional($f->order)->order_number }}</td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($f->mode === 'funds_own')
                            <x-badge tone="brand">Fonds propres</x-badge>
                        @else
                            <x-badge tone="indigo">Crédit-bail</x-badge>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ optional($f->bank)->name ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format(optional($f->order)->total_amount_ttc ?? 0, 0, ',', ' ') }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ optional($f->withdrawal_start_date)?->format('d/m/Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">
                        @if($f->withdrawal_start_date && $f->financing_duration_months)
                            {{ \Carbon\Carbon::parse($f->withdrawal_start_date)->addMonths($f->financing_duration_months)->format('d/m/Y') }}
                        @else <span class="text-slate-400">—</span> @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                        @if($f->derogation_motif)
                            <x-badge tone="warning">Dérogation</x-badge>
                        @else <span class="text-slate-400 text-[13px]">—</span> @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3 text-right border-l border-slate-100">
                        <a href="{{ route('f06.show', $f) }}" class="text-[12px] text-slate-500 hover:text-[#2DB56B] underline">Voir</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="p-0"><x-empty-state title="Aucun financement enregistré" description="Les financements sont créés depuis la fiche commande." icon="wallet-01" /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($financings->hasPages())
<div class="border-t border-slate-200 px-5 py-3">
    {{ $financings->links() }}
</div>
@endif
@endsection
