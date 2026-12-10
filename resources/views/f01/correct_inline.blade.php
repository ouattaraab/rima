@extends('layouts.app')

@section('title', 'Corriger les lignes rejetées')
@section('header', 'Corriger les lignes rejetées')

@section('content')
<x-page-header
    title="Corriger les lignes rejetées"
    description="Corrigez les lignes bloquantes puis relancez le contrôle, sans réimporter de fichier."
    :back="route('f01.import.form')" />

<div class="space-y-4">
    <x-stat-grid cols="4">
        <x-kpi label="Total lignes" :value="$preview['row_count']" />
        <x-kpi label="Valides" :value="$preview['valid_count']" tone="success" />
        <x-kpi label="Anomalies non bloquantes" :value="$preview['warning_count']" tone="warning" />
        <x-kpi label="Rejets bloquants" :value="$preview['error_count']" tone="danger" />
    </x-stat-grid>

    @if (count($rejected) === 0)
        <x-alert type="success" title="Aucune ligne rejetée">Vous pouvez créer le programme.</x-alert>
        <form method="POST" action="{{ route('f01.import.commit') }}" class="flex justify-end gap-2">
            @csrf
            <x-btn variant="outline" :href="route('f01.import.form')">Réimporter un fichier</x-btn>
            <x-btn type="submit" icon="tick-02">Créer le programme</x-btn>
        </form>
    @else
        <x-alert type="warning">
            <strong>{{ count($rejected) }}</strong> ligne(s) rejetée(s). Corrigez les valeurs puis relancez le contrôle.
        </x-alert>

        <form method="POST" action="{{ route('f01.import.correct-inline.apply') }}" class="space-y-4">
            @csrf

            <x-table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nature</th>
                        <th>Type de contrat</th>
                        <th>Catégorie</th>
                        <th>Code équip.</th>
                        <th>Bénéficiaire</th>
                        <th>Direction</th>
                        <th>Structure</th>
                        <th>CI</th>
                        <th>Date de livraison</th>
                        <th>Trim.</th>
                        <th class="num">PU (FCFA)</th>
                        <th>Erreurs</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rejected as $row)
                        @php $rn = $row['row_number']; $d = $row['data']; @endphp
                        <tr>
                            <td class="text-slate-500">L{{ $rn }}</td>
                            <td>
                                <select name="rows[{{ $rn }}][nature]" aria-label="Nature, ligne {{ $rn }}" class="min-w-[110px]">
                                    @foreach (['Vehicule' => 'Véhicule', 'Moto' => 'Moto'] as $opt => $lib)
                                        <option value="{{ $opt }}" @selected(($d['nature'] ?? '') === $opt)>{{ $lib }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="rows[{{ $rn }}][type_contrat]" aria-label="Type de contrat, ligne {{ $rn }}" class="min-w-[110px]">
                                    @foreach (['Flotte', 'Contrat'] as $opt)
                                        <option value="{{ $opt }}" @selected(($d['type_contrat'] ?? '') === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" name="rows[{{ $rn }}][categorie]" value="{{ $d['categorie'] ?? '' }}" aria-label="Catégorie, ligne {{ $rn }}" class="min-w-[100px]"></td>
                            <td><input type="text" name="rows[{{ $rn }}][code_equipement]" value="{{ $d['code_equipement'] ?? '' }}" placeholder="26SUDA01" aria-label="Code équipement, ligne {{ $rn }}" class="min-w-[120px] font-mono"></td>
                            <td><input type="text" name="rows[{{ $rn }}][matricule_beneficiaire]" value="{{ $d['matricule_beneficiaire'] ?? '' }}" placeholder="MAT ou Pool" aria-label="Bénéficiaire, ligne {{ $rn }}" class="min-w-[120px]"></td>
                            <td><input type="text" name="rows[{{ $rn }}][direction]" value="{{ $d['direction'] ?? '' }}" aria-label="Direction, ligne {{ $rn }}" class="min-w-[100px]"></td>
                            <td><input type="text" name="rows[{{ $rn }}][structure]" value="{{ $d['structure'] ?? '' }}" aria-label="Structure, ligne {{ $rn }}" class="min-w-[100px]"></td>
                            <td><input type="text" name="rows[{{ $rn }}][ci]" value="{{ $d['ci'] ?? '' }}" maxlength="10" aria-label="CI, ligne {{ $rn }}" class="min-w-[90px]"></td>
                            <td><input type="date" name="rows[{{ $rn }}][date_livraison_souhaitee]" value="{{ $d['date_livraison_souhaitee'] ?? '' }}" aria-label="Date de livraison, ligne {{ $rn }}" class="min-w-[140px]"></td>
                            <td><input type="number" name="rows[{{ $rn }}][trimestre]" min="1" max="4" value="{{ $d['trimestre'] ?? '' }}" aria-label="Trimestre, ligne {{ $rn }}" class="min-w-[70px]"></td>
                            <td class="num"><input type="number" step="0.01" name="rows[{{ $rn }}][budget_unitaire]" value="{{ $d['budget_unitaire'] ?? '' }}" aria-label="Prix unitaire, ligne {{ $rn }}" class="min-w-[130px] text-right"></td>
                            <td class="min-w-[220px] text-[12px]">
                                @foreach (($row['errors'] ?? []) as $e)
                                    <div class="text-rose-700">{{ $e }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="flex justify-end gap-2">
                <x-btn variant="outline" :href="route('f01.import.form')">Réimporter un fichier</x-btn>
                <x-btn type="submit" icon="refresh">Relancer le contrôle</x-btn>
            </div>
        </form>
    @endif
</div>
@endsection
