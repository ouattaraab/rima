@extends('layouts.app')

@section('title', 'Grille des modèles')
@section('header', 'Grille des modèles autorisés')

@section('content')
<x-page-header title="Grille des modèles"
               :description="$activeGrid
                   ? 'Version en vigueur : ' . $activeGrid->version . ' · ' . $grids->total() . ' version(s) au total'
                   : $grids->total() . ' version(s) de grille, aucune en vigueur'">
    @can('grid.manage')
    <x-slot name="actions">
        <x-btn icon="plus-sign" :href="route('f41.create')">Nouvelle version de grille</x-btn>
    </x-slot>
    @endcan
</x-page-header>

@include('f41.partials.nav')

@php
    $statuts = [
        'validated' => ['Validée', 'brand'],
        'submitted' => ['Soumise à validation', 'info'],
        'revision'  => ['En révision', 'warning'],
        'archived'  => ['Archivée', 'neutral'],
    ];
@endphp

@if($grids->isEmpty())
    <x-empty-state title="Aucune grille" description="Créez une première version de grille pour commencer." icon="dashboard-speed-01"
        :actionLabel="auth()->user()->can('grid.manage') ? 'Créer la première' : null"
        :actionHref="auth()->user()->can('grid.manage') ? route('f41.create') : null" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Version</th>
                <th>Statut</th>
                <th>Date d'effet</th>
                <th class="num">Modèles</th>
                <th>Validée par</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($grids as $g)
                @php [$libelle, $ton] = $statuts[$g->status] ?? [ucfirst($g->status), 'neutral']; @endphp
                <tr>
                    <td class="font-mono font-semibold whitespace-nowrap">{{ $g->version }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td class="whitespace-nowrap">{{ optional($g->effective_from)->format('d/m/Y') ?? '—' }}</td>
                    <td class="num">{{ $g->models_count }}</td>
                    <td>{{ optional($g->validator)->full_name ?? '—' }}</td>
                    <td class="actions">
                        <x-btn size="sm" variant="ghost" icon="download-02" :href="route('f41.export.csv', $g)">CSV</x-btn>
                        <x-btn size="sm" variant="outline" icon="view" :href="route('f41.show', $g)">Ouvrir</x-btn>
                    </td>
                </tr>
            @endforeach
        </tbody>
        @if($grids->hasPages())
            <x-slot name="footer">{{ $grids->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
