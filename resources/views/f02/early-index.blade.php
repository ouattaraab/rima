@extends('layouts.app')

@section('title', 'Renouvellements avant échéance')
@section('header', 'Renouvellements avant échéance')

@section('content')
@php
    $etats = [
        'draft' => ['Brouillon', 'draft'],
        'submitted' => ['Soumise', 'info'],
        'validated' => ['Validée', 'brand'],
        'complement_requested' => ['À compléter', 'warning'],
        'reported' => ['Reportée', 'warning'],
        'rejected' => ['Rejetée', 'danger'],
    ];
@endphp

<x-page-header
    title="Renouvellements avant échéance"
    :description="$items->total() . ' demande(s) de renouvellement anticipé : motif, décision DCGFL et date.'"
    :back="route('f02.index')" />

<x-filters :keys="['state', 'direction']">
    <select name="state" aria-label="État">
        <option value="">État : tous</option>
        @foreach ($etats as $cle => [$libelle])
            <option value="{{ $cle }}" @selected($state === $cle)>{{ $libelle }}</option>
        @endforeach
    </select>
    @if ($direction)
        <input type="hidden" name="direction" value="{{ $direction }}">
    @endif
</x-filters>

@if ($items->isEmpty())
    <x-empty-state title="Aucune demande" description="Aucune demande de renouvellement anticipé ne correspond." icon="refresh" />
@else
    <x-table>
        <thead>
            <tr>
                <th>N° demande</th>
                <th>État</th>
                <th>Code équip.</th>
                <th>Immo DBCG</th>
                <th>Immo DFC</th>
                <th>Immat.</th>
                <th>Modèle</th>
                <th>Direction</th>
                <th>Bénéficiaire</th>
                <th>Mise à disposition</th>
                <th>Contrat</th>
                <th>Échéance</th>
                <th>Motif</th>
                <th>Décision DCGFL</th>
                <th>Date décision</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                @php
                    $v = $item->replacedVehicle;
                    $mad = $v?->commissioning_date ?? $v?->provision_date;
                    $decision = null;
                    $decisionDate = null;
                    if ($item->dcgfl_decision_date) {
                        $decision = 'Validée';
                        $decisionDate = $item->dcgfl_decision_date;
                    } elseif ($item->state === 'rejected') {
                        $decision = 'Rejetée';
                        $decisionDate = $item->dbcg_decision_date;
                    } elseif ($item->state === 'submitted') {
                        $decision = 'En attente';
                    }
                    [$libelle, $ton] = $etats[$item->state] ?? [ucfirst($item->state), 'neutral'];
                    $motif = \App\Domain\Incorporation\Models\OutOfBudgetRequest::MOTIFS[$item->motif] ?? $item->motif;
                @endphp
                <tr>
                    <td class="font-semibold whitespace-nowrap">
                        @can('out_of_budget.view')
                            <a href="{{ route('f03.show', $item) }}" class="underline hover:text-[#009845]">{{ $item->request_number }}</a>
                        @else
                            {{ $item->request_number }}
                        @endcan
                    </td>
                    <td class="whitespace-nowrap"><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ $v?->code_equipement ?? '—' }}</td>
                    <td>{{ $v?->code_immo_dbcg ?? '—' }}</td>
                    <td>{{ $v?->code_immo_dfc ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $v?->registration_number ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $v ? trim($v->brand . ' ' . $v->model) : '—' }}</td>
                    <td>{{ $item->requesting_direction ?? '—' }}</td>
                    <td>{{ $item->beneficiary_pool ? 'Pool' : ($item->beneficiary_matricule ?? '—') }}</td>
                    <td class="whitespace-nowrap">{{ $mad ? \Carbon\Carbon::parse($mad)->format('d/m/Y') : '—' }}</td>
                    <td>{{ $v?->contract_type ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ optional($v?->theoretical_renewal_date)->format('d/m/Y') ?? '—' }}</td>
                    <td><div class="max-w-[240px] truncate" title="{{ $motif }}">{{ $motif }}</div></td>
                    <td class="whitespace-nowrap">{{ $decision ?? '—' }}</td>
                    <td class="whitespace-nowrap">{{ $decisionDate ? \Carbon\Carbon::parse($decisionDate)->format('d/m/Y') : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
        @if ($items->hasPages())
            <x-slot name="footer">{{ $items->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
