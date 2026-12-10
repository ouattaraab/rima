@extends('layouts.app')

@section('title', "Corriger les lignes rejetees")
@section('header', "Corriger les lignes rejetees")

@section('content')
<x-page-header
    title="Correction en ligne des lignes rejetees"
    description="BPMN F01 (CDC p.23) : corrigez directement les lignes bloquantes puis re-evaluez sans reimporter de fichier."
    :back="route('f01.import.form')" />

@if (session('success'))
    <div class="mb-4 p-4 bg-green-50 border-l-4 border-green-500 text-[13px] text-green-800">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-500 text-[13px] text-rose-800">{{ session('error') }}</div>
@endif

<x-stat-grid cols="4" class="mb-6">
    <x-kpi label="Total lignes" :value="$preview['row_count']" />
    <x-kpi label="Valides" :value="$preview['valid_count']" tone="success" />
    <x-kpi label="Anomalies non bloquantes" :value="$preview['warning_count']" tone="warning" />
    <x-kpi label="Rejets bloquants" :value="$preview['error_count']" tone="danger" />
</x-stat-grid>

@if (count($rejected) === 0)
    <div class="p-6 text-center text-[13px] text-slate-500 border border-dashed border-slate-200 rounded-md">
        Aucune ligne rejetee. Vous pouvez revenir a l'apercu et confirmer l'import.
        <div class="mt-4">
            <x-btn :href="route('f01.import.form')" variant="secondary">Retour</x-btn>
        </div>
    </div>
@else
    <div class="p-4 mb-4 bg-amber-50 border-l-4 border-amber-500 text-[13px] text-amber-800">
        <strong>{{ count($rejected) }}</strong> ligne(s) rejetee(s). Corrigez les valeurs puis cliquez sur "Valider les corrections" pour re-evaluer.
    </div>

    <form method="POST" action="{{ route('f01.import.correct-inline.apply') }}">
        @csrf

        <div class="overflow-x-auto border border-slate-200 rounded-md">
            <table class="min-w-full divide-y divide-slate-200 text-[12px]">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">#</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Nature</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Type contrat</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Categorie</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Code equip.</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Beneficiaire</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Direction</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Structure</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">CI</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Date liv.</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Trim.</th>
                        <th class="px-3 py-2 text-right text-[11px] font-medium text-slate-500 uppercase">PU (FCFA)</th>
                        <th class="px-3 py-2 text-left text-[11px] font-medium text-slate-500 uppercase">Erreurs</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($rejected as $row)
                        @php $rn = $row['row_number']; $d = $row['data']; @endphp
                        <tr class="align-top">
                            <td class="px-3 py-2 text-slate-400">L{{ $rn }}</td>
                            <td class="px-3 py-2">
                                <select name="rows[{{ $rn }}][nature]" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]">
                                    @foreach (['Vehicule', 'Moto'] as $opt)
                                        <option value="{{ $opt }}" @if (($d['nature'] ?? '') === $opt) selected @endif>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2">
                                <select name="rows[{{ $rn }}][type_contrat]" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]">
                                    @foreach (['Flotte', 'Contrat'] as $opt)
                                        <option value="{{ $opt }}" @if (($d['type_contrat'] ?? '') === $opt) selected @endif>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][categorie]" value="{{ $d['categorie'] ?? '' }}" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][code_equipement]" value="{{ $d['code_equipement'] ?? '' }}" placeholder="26SUDA01" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px] font-mono"></td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][matricule_beneficiaire]" value="{{ $d['matricule_beneficiaire'] ?? '' }}" placeholder="MAT ou Pool" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][direction]" value="{{ $d['direction'] ?? '' }}" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][structure]" value="{{ $d['structure'] ?? '' }}" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="text" name="rows[{{ $rn }}][ci]" value="{{ $d['ci'] ?? '' }}" maxlength="10" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="date" name="rows[{{ $rn }}][date_livraison_souhaitee]" value="{{ $d['date_livraison_souhaitee'] ?? '' }}" class="w-full border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2"><input type="number" name="rows[{{ $rn }}][trimestre]" min="1" max="4" value="{{ $d['trimestre'] ?? '' }}" class="w-20 border border-slate-300 rounded-md px-2 py-1 text-[12px]"></td>
                            <td class="px-3 py-2 text-right"><input type="number" step="0.01" name="rows[{{ $rn }}][budget_unitaire]" value="{{ $d['budget_unitaire'] ?? '' }}" class="w-28 border border-slate-300 rounded-md px-2 py-1 text-right text-[12px]"></td>
                            <td class="px-3 py-2 text-rose-600 max-w-xs">
                                @foreach (($row['errors'] ?? []) as $e)
                                    <div>• {{ $e }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between gap-3 pt-6 border-t border-slate-200 mt-6">
            <x-btn variant="secondary" :href="route('f01.import.form')">Reimporter un fichier corrige</x-btn>
            <x-btn type="submit" icon="refresh">Valider les corrections et re-evaluer</x-btn>
        </div>
    </form>
@endif
@endsection
