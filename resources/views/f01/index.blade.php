@extends('layouts.app')

@section('title', 'Programme budgétaire')
@section('header', 'Programme budgétaire')

@section('content')
<x-page-header title="Programme budgétaire" description="Intégration et suivi des programmes DBCG par exercice.">
    @can('program.manage')
    <x-slot name="actions">
        <x-btn variant="secondary" icon="plus-sign" :href="route('f01.create')">Créer manuellement</x-btn>
        <x-btn icon="upload-02" :href="route('f01.import.form')">Importer un programme</x-btn>
    </x-slot>
    @endcan
</x-page-header>

@php
    // Statut technique → libellé affiché et couleur
    $statuts = ['draft' => ['Brouillon', 'draft'], 'validated' => ['Validé', 'brand'], 'locked' => ['Verrouillé', 'warning']];
@endphp

@if($programs->isEmpty())
    <x-empty-state title="Aucun programme pour le moment" description="Importez votre premier programme budgétaire DBCG." icon="invoice-03"
        :actionLabel="auth()->user()->can('program.manage') ? 'Importer le premier' : null"
        :actionHref="auth()->user()->can('program.manage') ? route('f01.import.form') : null" />
@else
    <x-table>
        <thead>
            <tr>
                <th>Exercice</th>
                <th>Référence DG</th>
                <th class="num">Lignes</th>
                <th class="num">Enveloppe (FCFA)</th>
                <th>Statut</th>
                <th>Importé le</th>
                <th class="actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($programs as $program)
                @php [$libelle, $ton] = $statuts[$program->status] ?? [ucfirst($program->status), 'neutral']; @endphp
                <tr>
                    <td class="font-semibold">{{ $program->exercise_year }}</td>
                    <td>{{ $program->dg_decision_reference ?? '—' }}</td>
                    <td class="num">{{ $program->lines_count }}</td>
                    <td class="num">{{ number_format($program->enveloppe_total ?? 0, 0, ',', ' ') }}</td>
                    <td><x-badge :tone="$ton">{{ $libelle }}</x-badge></td>
                    <td class="whitespace-nowrap">{{ optional($program->imported_at)->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="actions"><x-btn size="sm" variant="outline" icon="view" :href="route('f01.show', $program)">Ouvrir</x-btn></td>
                </tr>
            @endforeach
        </tbody>
        @if($programs->hasPages())
            <x-slot name="footer">{{ $programs->links() }}</x-slot>
        @endif
    </x-table>
@endif
@endsection
