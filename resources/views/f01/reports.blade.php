@extends('layouts.app')

@section('title', "Rapports consolidés - {$program->exercise_year}")
@section('header', "Rapports consolidés - {$program->exercise_year}")

@section('content')
<x-page-header title="Rapports consolidés" :description="'Programme ' . $program->exercise_year . ' — synthèse par dimension.'" :back="route('f01.show', $program)">
    <x-slot name="actions">
        <x-btn icon="download-02" :href="route('f01.export', $program)">Export Excel</x-btn>
    </x-slot>
</x-page-header>

@php
    $sections = [
        'Par nature' => $reports['by_nature'],
        'Par catégorie' => $reports['by_category'],
        'Par type de besoin' => $reports['by_need_type'],
        'Par type de contrat' => $reports['by_contract_type'],
        'Par structure' => $reports['by_structure'],
        'Par trimestre' => $reports['by_quarter'],
    ];
@endphp

<div class="space-y-4">
    <x-stat-grid cols="3">
        <x-kpi label="Total lignes" :value="$reports['total_lines']" />
        <x-kpi label="Enveloppe totale (FCFA)" :value="number_format($reports['total_envelope'], 0, ',', ' ')" />
        <x-kpi label="Montant notifié" :value="number_format($program->notified_amount ?? 0, 0, ',', ' ')" />
    </x-stat-grid>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
        @foreach ($sections as $titre => $rows)
            <div class="min-w-0">
                <h3 class="text-[15px] font-bold text-slate-900 mb-2">{{ $titre }}</h3>
                @if (count($rows) === 0)
                    <p class="prima-card p-4 text-[13px] text-slate-500">Aucune donnée.</p>
                @else
                    <x-table>
                        <thead>
                            <tr>
                                <th>Valeur</th>
                                <th class="num">Lignes</th>
                                <th class="num">Enveloppe (FCFA)</th>
                                <th class="num">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $pct = $reports['total_envelope'] > 0 ? ($row->env / $reports['total_envelope']) * 100 : 0; @endphp
                                <tr>
                                    <td>{{ $row->k === 'Vehicule' ? 'Véhicule' : ($row->k ?? '(vide)') }}</td>
                                    <td class="num">{{ $row->n }}</td>
                                    <td class="num whitespace-nowrap">{{ number_format($row->env, 0, ',', ' ') }}</td>
                                    <td class="num whitespace-nowrap">{{ number_format($pct, 1, ',', ' ') }} %</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </div>
        @endforeach
    </div>

    <x-card :title="'Codes équipement notifiés (' . count($reports['equipment_codes']) . ')'">
        @if (count($reports['equipment_codes']) === 0)
            <p class="text-[13px] text-slate-500">Aucun code équipement.</p>
        @else
            <div class="flex flex-wrap gap-1.5">
                @foreach ($reports['equipment_codes'] as $code)
                    <x-badge tone="neutral" class="font-mono">{{ $code }}</x-badge>
                @endforeach
            </div>
        @endif
    </x-card>
</div>
@endsection
