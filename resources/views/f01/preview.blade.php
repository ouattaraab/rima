@extends('layouts.app')

@section('title', "Aperçu de l'import")
@section('header', "Aperçu de l'import")

@section('content')
<x-page-header title="Aperçu avant import" description="Exercice {{ $form_data['exercise_year'] }} — {{ $preview['row_count'] }} lignes lues." :back="route('f01.import.form')" />

@if (!empty($preview['parse_error']))
    <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
        <strong>Erreur de parsing :</strong> {{ $preview['parse_error'] }}
    </div>
@endif

@if (!empty($preview['missing_columns']))
    <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">
        <strong>Colonnes manquantes (CT-F01-02) :</strong>
        {{ implode(', ', $preview['missing_columns']) }}
    </div>
@endif

<x-stat-grid cols="4" class="mb-6">
    <x-kpi label="Total lignes" :value="$preview['row_count']" />
    <x-kpi label="Valides" :value="$preview['valid_count']" tone="success" />
    <x-kpi label="Anomalies non bloquantes" :value="$preview['warning_count']" tone="warning" />
    <x-kpi label="Erreurs bloquantes" :value="$preview['error_count']" tone="danger" />
</x-stat-grid>

<div class="overflow-x-auto mb-6">
    <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50/50">
            <tr>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide">#</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Statut</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Code équip.</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Nature</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Direction</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Qté</th>
                <th class="px-5 py-2.5 text-right text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">PU</th>
                <th class="px-5 py-2.5 text-left text-[11px] font-medium text-slate-400 uppercase tracking-wide border-l border-slate-200">Messages</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach (($preview['rows'] ?? []) as $row)
            <tr class="hover:bg-slate-50/50 transition-colors
                @if ($row['status'] === 'blocking') bg-rose-50/40
                @elseif ($row['status'] === 'warning') bg-amber-50/40
                @endif">
                <td class="whitespace-nowrap px-5 py-3 text-[12px] text-slate-500">L{{ $row['row_number'] }}</td>
                <td class="whitespace-nowrap px-5 py-3 border-l border-slate-100">
                    @if ($row['status'] === 'blocking')
                        <x-badge tone="danger">Bloquant</x-badge>
                    @elseif ($row['status'] === 'warning')
                        <x-badge tone="warning">Anomalie</x-badge>
                    @else
                        <x-badge tone="brand">Valide</x-badge>
                    @endif
                </td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 font-medium border-l border-slate-100">{{ $row['data']['code_equipement'] ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $row['data']['nature'] ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-[13px] text-slate-700 border-l border-slate-100">{{ $row['data']['direction'] ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ $row['data']['quantite'] ?? '—' }}</td>
                <td class="whitespace-nowrap px-5 py-3 text-right text-[13px] text-slate-700 border-l border-slate-100">{{ number_format((float) ($row['data']['budget_unitaire'] ?? 0), 0, ',', ' ') }}</td>
                <td class="px-5 py-3 text-[12px] border-l border-slate-100">
                    @foreach (($row['errors'] ?? []) as $err) <div class="text-rose-600">• {{ $err }}</div> @endforeach
                    @foreach (($row['warnings'] ?? []) as $w) <div class="text-amber-600">• {{ $w }}</div> @endforeach
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- BPMN F01 CDC p.23 : le rapport d'anomalies propose les deux actions au Gestionnaire DBCG --}}
<form method="POST" action="{{ route('f01.import.commit') }}" class="border-t border-slate-200 pt-5 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
    @csrf
    <div class="flex-1">
        @if ($preview['error_count'] > 0)
            <x-checkbox name="skip_blocking_rows" value="1" label="Importer seulement les lignes valides et avec anomalies ({{ $preview['valid_count'] }} lignes)" />
        @else
            <span class="text-[13px] text-slate-700">Pret a creer <strong>{{ $preview['valid_count'] }}</strong> lignes.</span>
        @endif
    </div>
    <div class="flex items-center gap-3 flex-wrap">
        @if ($preview['error_count'] > 0)
            <x-btn variant="secondary" icon="edit-02" :href="route('f01.import.correct-inline')">Corriger en ligne les lignes rejetees</x-btn>
        @endif
        <x-btn variant="secondary" icon="upload-cloud" :href="route('f01.import.form')">Reimporter un fichier corrige</x-btn>
        <x-btn type="submit" icon="tick-02" :disabled="$preview['error_count'] > 0 && $preview['valid_count'] === 0"
               :class="($preview['error_count'] > 0 && $preview['valid_count'] === 0) ? 'opacity-50 cursor-not-allowed' : ''">
            Confirmer et creer le programme
        </x-btn>
    </div>
</form>
@endsection
