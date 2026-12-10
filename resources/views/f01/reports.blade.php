@extends('layouts.app')

@section('title', "Rapports consolides - {$program->exercise_year}")
@section('header', "Rapports consolides - {$program->exercise_year}")

@section('content')
<x-page-header title="Rapports consolides" description="Programme {{ $program->exercise_year }} - synthese par dimension (CDC F01 p.23)." :back="route('f01.show', $program)" >
    <x-slot name="actions">
        <x-btn icon="download-02" :href="route('f01.export', $program)">Export Excel</x-btn>
    </x-slot>
</x-page-header>

<x-stat-grid cols="3" class="mb-6">
    <x-kpi label="Total lignes" :value="$reports['total_lines']" />
    <x-kpi label="Enveloppe totale (FCFA)" :value="number_format($reports['total_envelope'], 0, ',', ' ')" />
    <x-kpi label="Montant notifie" :value="number_format($program->notified_amount ?? 0, 0, ',', ' ')" />
</x-stat-grid>

@php
    $renderGrouped = function (string $title, $rows, $total) {
        return [$title, $rows, $total];
    };
    $sections = [
        ['title' => 'Par nature', 'rows' => $reports['by_nature']],
        ['title' => 'Par categorie', 'rows' => $reports['by_category']],
        ['title' => 'Par type de besoin', 'rows' => $reports['by_need_type']],
        ['title' => 'Par type de contrat', 'rows' => $reports['by_contract_type']],
        ['title' => 'Par structure', 'rows' => $reports['by_structure']],
        ['title' => 'Par trimestre', 'rows' => $reports['by_quarter']],
    ];
@endphp

@foreach ($sections as $section)
    <div class="mb-6 border-t border-slate-200 pt-4">
        <h3 class="text-[13px] font-semibold text-slate-900 mb-3">{{ $section['title'] }}</h3>
        @if (count($section['rows']) === 0)
            <p class="text-[12px] text-slate-400">Aucune donnee.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/50">
                        <tr>
                            <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">Valeur</th>
                            <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Lignes</th>
                            <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Enveloppe (FCFA)</th>
                            <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($section['rows'] as $row)
                            @php
                                $pct = $reports['total_envelope'] > 0 ? ($row->env / $reports['total_envelope']) * 100 : 0;
                            @endphp
                            <tr>
                                <td class="px-5 py-2 text-[13px] text-slate-700">{{ $row->k ?? '(vide)' }}</td>
                                <td class="px-5 py-2 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $row->n }}</td>
                                <td class="px-5 py-2 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format($row->env, 0, ',', ' ') }}</td>
                                <td class="px-5 py-2 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format($pct, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endforeach

<div class="mt-8 border-t border-slate-200 pt-4">
    <h3 class="text-[13px] font-semibold text-slate-900 mb-3">Liste des codes equipement notifies ({{ count($reports['equipment_codes']) }})</h3>
    @if (count($reports['equipment_codes']) === 0)
        <p class="text-[12px] text-slate-400">Aucun code equipement.</p>
    @else
        <div class="flex flex-wrap gap-1.5 text-[11px]">
            @foreach ($reports['equipment_codes'] as $code)
                <span class="rounded-full inline-block px-2 py-0.5 border border-slate-200 bg-slate-50 ">{{ $code }}</span>
            @endforeach
        </div>
    @endif
</div>
@endsection
