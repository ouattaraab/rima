@extends('layouts.app')
@section('title', 'Immatriculations définitives')
@section('header', 'Immatriculations')
@section('content')

<x-page-header title="Immatriculations définitives" description="Suivi de la vérification DBCG sur la période." :back="route('f08.index')" />

<x-stat-grid :cols="3" class="mb-4">
    <x-kpi label="En attente DBCG" :value="$counts['pending']" tone="warning" />
    <x-kpi label="Vérifiées DBCG" :value="$counts['verified']" tone="success" />
    <x-kpi label="Rejetées DBCG" :value="$counts['rejected']" tone="danger" />
</x-stat-grid>

<x-filters :keys="['from','to','status']">
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Du <input type="date" name="from" value="{{ $from }}"></label>
    <label class="flex items-center gap-1.5 text-[12px] text-slate-500">Au <input type="date" name="to" value="{{ $to }}"></label>
    <select name="status" class="filter-input" aria-label="Statut">
        <option value="">Statut : tous</option>
        <option value="pending_dbcg" @selected($status === 'pending_dbcg')>En attente DBCG</option>
        <option value="verified" @selected($status === 'verified')>Vérifiées</option>
        <option value="rejected_by_dbcg" @selected($status === 'rejected_by_dbcg')>Rejetées</option>
    </select>
</x-filters>

@if($registrations->isEmpty())
    <x-empty-state title="Aucune immatriculation définitive" description="Aucun résultat sur la période choisie." icon="tag-01" />
@else
    <x-table>
        <thead>
            <tr>
                <th>N° définitif</th>
                <th>Châssis</th>
                <th>Émission</th>
                <th>Pose des plaques</th>
                <th>Statut</th>
                <th>Vérifiée par</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($registrations as $r)
                @php
                    [$libelle, $ton] = [
                        'verified' => ['Vérifiée', 'success'],
                        'rejected_by_dbcg' => ['Rejetée', 'danger'],
                        'pending_dbcg' => ['En attente DBCG', 'warning'],
                        'draft' => ['Brouillon', 'draft'],
                    ][$r->workflow_status] ?? ['—', 'neutral'];
                @endphp
                <tr>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $r->number }}</td>
                    <td class="font-mono whitespace-nowrap">{{ $r->vehicle?->chassis_number ?: '—' }}</td>
                    <td>{{ optional($r->issue_date)->format('d/m/Y') }}</td>
                    <td>{{ optional($r->posted_date)->format('d/m/Y') ?: '—' }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td>{{ $r->verifier?->full_name ?: '—' }}</td>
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
