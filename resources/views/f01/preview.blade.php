@extends('layouts.app')

@section('title', "Aperçu de l'import")
@section('header', "Aperçu de l'import")

@section('content')
<x-page-header title="Aperçu avant import" :description="'Exercice ' . $form_data['exercise_year'] . ' — ' . $preview['row_count'] . ' lignes lues.'" :back="route('f01.import.form')" />

<div class="space-y-4">
    @if (!empty($preview['parse_error']))
        <x-alert type="danger" title="Fichier illisible">{{ $preview['parse_error'] }}</x-alert>
    @endif

    @if (!empty($preview['missing_columns']))
        <x-alert type="danger" title="Colonnes manquantes">{{ implode(', ', $preview['missing_columns']) }}</x-alert>
    @endif

    <x-stat-grid cols="4">
        <x-kpi label="Total lignes" :value="$preview['row_count']" />
        <x-kpi label="Valides" :value="$preview['valid_count']" tone="success" />
        <x-kpi label="Anomalies non bloquantes" :value="$preview['warning_count']" tone="warning" />
        <x-kpi label="Erreurs bloquantes" :value="$preview['error_count']" tone="danger" />
    </x-stat-grid>

    @if (empty($preview['rows']))
        <x-empty-state title="Aucune ligne lue" description="Vérifiez le fichier puis recommencez l’import." icon="file-01" />
    @else
        <x-table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Statut</th>
                    <th>Code équip.</th>
                    <th>Nature</th>
                    <th>Direction</th>
                    <th class="num">Qté</th>
                    <th class="num">PU (FCFA)</th>
                    <th>Messages</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($preview['rows'] as $row)
                    <tr>
                        <td class="text-slate-500">L{{ $row['row_number'] }}</td>
                        <td>
                            @if ($row['status'] === 'blocking')
                                <x-badge tone="danger">Bloquant</x-badge>
                            @elseif ($row['status'] === 'warning')
                                <x-badge tone="warning">Anomalie</x-badge>
                            @else
                                <x-badge tone="brand">Valide</x-badge>
                            @endif
                        </td>
                        <td class="font-semibold whitespace-nowrap">{{ $row['data']['code_equipement'] ?? '—' }}</td>
                        <td>{{ $row['data']['nature'] ?? '—' }}</td>
                        <td>{{ $row['data']['direction'] ?? '—' }}</td>
                        <td class="num">{{ $row['data']['quantite'] ?? '—' }}</td>
                        <td class="num whitespace-nowrap">{{ number_format((float) ($row['data']['budget_unitaire'] ?? 0), 0, ',', ' ') }}</td>
                        <td class="min-w-[240px]">
                            @foreach (($row['errors'] ?? []) as $err) <div class="text-[12px] text-rose-700">{{ $err }}</div> @endforeach
                            @foreach (($row['warnings'] ?? []) as $w) <div class="text-[12px] text-amber-700">{{ $w }}</div> @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
    @endif

    <form method="POST" action="{{ route('f01.import.commit') }}" class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        @csrf
        <div class="flex-1">
            @if ($preview['error_count'] > 0)
                {{-- Obligatoire : sans cette case, l'import avec erreurs bloquantes est refusé. --}}
                <x-checkbox name="skip_blocking_rows" value="1" :label="'Importer seulement les lignes valides et avec anomalies (' . ($preview['row_count'] - $preview['error_count']) . ' lignes)'" required />
            @else
                <span class="text-[13px] text-slate-700">Prêt à créer <strong>{{ $preview['row_count'] }}</strong> lignes.</span>
            @endif
        </div>
        <div class="flex flex-wrap justify-end gap-2">
            <x-btn variant="outline" icon="cloud-upload" :href="route('f01.import.form')">Réimporter un fichier</x-btn>
            @if ($preview['error_count'] > 0)
                <x-btn variant="secondary" icon="edit-02" :href="route('f01.import.correct-inline')">Corriger les lignes rejetées</x-btn>
            @endif
            <x-btn type="submit" icon="tick-02" :disabled="$preview['error_count'] > 0 && $preview['error_count'] >= $preview['row_count']">Créer le programme</x-btn>
        </div>
    </form>
</div>
@endsection
