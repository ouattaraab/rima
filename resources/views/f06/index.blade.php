@extends('layouts.app')

@section('title', 'Financements')
@section('header', 'Financement')

@section('content')
<x-page-header title="Financements" :description="'Fonds propres (J@DE) et crédit-bail par commande. Alerte d\'échéance ' . $alertDays . ' jours avant la fin.'">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="chart-line-data-01" :href="route('f06.reports.byBank')">Par banque</x-btn>
        <x-btn variant="secondary" icon="clock-01" :href="route('f06.reports.pending')">Contrats en attente</x-btn>
    </x-slot>
</x-page-header>

@php
    $approbations = [
        'pending_validator_dfc' => ['Approbation DFC attendue', 'warning'],
        'approved' => ['Approuvé', 'success'],
        'rejected' => ['Rejeté', 'danger'],
    ];
@endphp

<x-filters :keys="['mode', 'status']">
    <select name="mode" aria-label="Mode">
        <option value="">Mode : tous</option>
        <option value="funds_own" @selected($mode === 'funds_own')>Fonds propres</option>
        <option value="credit_bail" @selected($mode === 'credit_bail')>Crédit-bail</option>
    </select>
    <select name="status" aria-label="Statut">
        <option value="">Statut : tous</option>
        @foreach ($approbations as $cle => [$libelle])
            <option value="{{ $cle }}" @selected($status === $cle)>{{ $libelle }}</option>
        @endforeach
    </select>
</x-filters>

@if ($financings->isEmpty())
    <x-empty-state title="Aucun financement"
        :description="$mode || $status ? 'Aucun financement ne correspond à ces filtres.' : 'Les financements sont créés depuis la fiche d\'une commande.'"
        icon="wallet-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Commande</th>
                <th>Mode</th>
                <th>Statut</th>
                <th>Banque</th>
                <th class="num">Montant TTC (FCFA)</th>
                <th>Début retrait</th>
                <th>Fin théorique</th>
                <th>Dérogation</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($financings as $f)
                @php [$libelle, $ton] = $approbations[$f->approval_status] ?? ['—', 'neutral']; @endphp
                <tr>
                    <td class="font-mono whitespace-nowrap">{{ optional($f->order)->order_number }}</td>
                    <td>{{ $f->mode === 'funds_own' ? 'Fonds propres' : 'Crédit-bail' }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ optional($f->bank)->name ?? '—' }}</td>
                    <td class="num">{{ number_format(optional($f->order)->total_amount_ttc ?? 0, 0, ',', ' ') }}</td>
                    <td>{{ optional($f->withdrawal_start_date)?->format('d/m/Y') ?? '—' }}</td>
                    <td>
                        @if ($f->withdrawal_start_date && $f->financing_duration_months)
                            {{ \Carbon\Carbon::parse($f->withdrawal_start_date)->addMonths($f->financing_duration_months)->format('d/m/Y') }}
                        @else — @endif
                    </td>
                    <td>@if ($f->derogation_motif)<x-badge tone="warning">Dérogation</x-badge>@else — @endif</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f06.show', $f)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if ($financings->hasPages())
            <x-slot name="footer">{{ $financings->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
