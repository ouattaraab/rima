@extends('layouts.app')
@section('title', 'Immatriculations provisoires')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculations provisoires" description="Échéances des plaques provisoires (période sur la fin de validité)." :back="route('f08.index')">
    <x-slot name="actions">
        <x-btn variant="secondary" icon="download-02" :href="route('f08.reports.provisionals.export', compact('from','to'))">Exporter en CSV</x-btn>
    </x-slot>
</x-page-header>

<x-stat-grid :cols="3" class="mb-4">
    <x-kpi label="Provisoires actives" :value="$counts['active']" tone="success" />
    <x-kpi label="Expirent sous 30 jours" :value="$counts['expiring_30']" tone="warning" />
    <x-kpi label="Expirées" :value="$counts['expired']" tone="danger" />
</x-stat-grid>

<x-filters :keys="['from','to']">
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Du <input type="date" name="from" value="{{ $from }}"></label>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Au <input type="date" name="to" value="{{ $to }}"></label>
</x-filters>

@if($registrations->isEmpty())
    <x-empty-state title="Aucune immatriculation provisoire" description="Aucun résultat sur la période choisie." icon="tag-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>N° provisoire</th>
                <th>Châssis</th>
                <th>Émission</th>
                <th>Fin de validité</th>
                <th>Jours restants</th>
                <th>Document</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($registrations as $r)
                @php
                    $days = $r->validity_end ? \Carbon\Carbon::now()->diffInDays($r->validity_end, false) : null;
                    $ton = $days === null ? 'neutral' : ($days < 0 ? 'danger' : ($days <= 14 ? 'warning' : 'success'));
                @endphp
                <tr>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $r->number }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $r->vehicle?->chassis_number ?: '—' }}</td>
                    <td>{{ optional($r->issue_date)->format('d/m/Y') }}</td>
                    <td>{{ optional($r->validity_end)->format('d/m/Y') ?: '—' }}</td>
                    <td><x-badge :tone="$ton">{{ $days !== null ? (int) $days . ' j' : '—' }}</x-badge></td>
                    <td>{{ $r->document_path ? 'Joint' : '—' }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f08.show', $r)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if($registrations->hasPages())
            <x-slot name="footer">{{ $registrations->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
