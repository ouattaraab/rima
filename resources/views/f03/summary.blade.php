@extends('layouts.app')

@section('title', 'Cumul besoins hors budget')
@section('header', 'Cumul besoins hors budget')

@section('content')
<x-page-header
    title="Cumul des besoins hors budget validés"
    description="Montant cumulé par exercice et par direction."
    :back="route('f03.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f03.export', request()->only('year'))">Export CSV</x-btn>
    </x-slot>
</x-page-header>

<x-filters :action="route('f03.summary')" :keys="['year']">
    <select name="year" aria-label="Exercice">
        <option value="">Exercice : tous</option>
        @foreach ($yearsList as $y)
            <option value="{{ $y }}" @selected((string) $year === (string) $y)>{{ $y }}</option>
        @endforeach
    </select>
</x-filters>

<div class="space-y-4">
    <x-stat-grid cols="4">
        <x-kpi label="Demandes validées" :value="number_format((int) $totals['nb'], 0, ',', ' ')" tone="success" />
        <x-kpi label="Montant total (FCFA)" :value="number_format((float) $totals['total'], 0, ',', ' ')" />
        <x-kpi label="Exercices couverts" :value="$rows->groupBy('exercise_year')->count()" />
        <x-kpi label="Directions concernées" :value="$rows->pluck('requesting_direction')->unique()->count()" />
    </x-stat-grid>

    @if ($rows->isEmpty())
        <x-empty-state title="Aucun besoin validé" description="Aucun besoin hors budget validé sur ce périmètre." icon="flag-01" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>Exercice</th>
                    <th>Direction</th>
                    <th class="num">Nb demandes</th>
                    <th class="num">Montant cumulé (FCFA)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="font-semibold">{{ $row->exercise_year }}</td>
                        <td>{{ $row->requesting_direction ?: '—' }}</td>
                        <td class="num">{{ number_format((int) $row->nb, 0, ',', ' ') }}</td>
                        <td class="num whitespace-nowrap font-semibold">{{ number_format((float) $row->total, 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-bold text-slate-900">
                <tr>
                    <th colspan="2" class="text-left">Total</th>
                    <th class="num">{{ number_format((int) $totals['nb'], 0, ',', ' ') }}</th>
                    <th class="num">{{ number_format((float) $totals['total'], 0, ',', ' ') }}</th>
                </tr>
            </tfoot>
        </x-table>
    @endif
</div>
@endsection
