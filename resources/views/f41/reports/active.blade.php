@extends('layouts.app')

@section('title', 'Grille en vigueur')
@section('header', 'Grille en vigueur')

@section('content')
<x-page-header title="Grille en vigueur"
               :description="$grid ? 'Grille ' . $grid->version . ($grid->validated_at ? ' validée le ' . $grid->validated_at->format('d/m/Y') : '') : 'Aucune grille validée'" />

@include('f41.partials.nav')

@if(!$grid)
    <x-empty-state title="Aucune grille validée" description="La grille apparaîtra ici dès sa validation." icon="dashboard-speed-01" />
@elseif($byGroup->isEmpty())
    <x-empty-state title="Aucun modèle actif" description="La grille en vigueur ne contient pas de modèle actif." icon="truck" />
@else
    <x-filters :keys="['group_by']">
        <select name="group_by" aria-label="Grouper par">
            <option value="category_code" @selected($groupBy === 'category_code')>Grouper par catégorie</option>
            <option value="usage" @selected($groupBy === 'usage')>Grouper par usage</option>
            <option value="nature" @selected($groupBy === 'nature')>Grouper par nature</option>
        </select>
    </x-filters>

    <div class="space-y-4">
        @foreach($byGroup as $groupKey => $groupModels)
            <section>
                <h3 class="text-[15px] font-bold text-slate-900 mb-2">
                    {{ $groupKey === 'Vehicule' ? 'Véhicule' : ($groupKey ?: 'Non défini') }}
                    <span class="text-[12px] font-medium text-slate-500">{{ $groupModels->count() }} modèle(s)</span>
                </h3>
                <x-table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Marque et modèle</th>
                            <th>Version</th>
                            <th class="num">Prix de référence (FCFA)</th>
                            <th>Date du prix</th>
                            <th class="num">Garantie</th>
                            <th class="num">Délai (semaines)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupModels as $m)
                            <tr>
                                <td class="font-mono whitespace-nowrap">{{ $m->code }}</td>
                                <td>{{ $m->brand }} {{ $m->model }}</td>
                                <td>{{ $m->version ?: '—' }}</td>
                                <td class="num">{{ number_format($m->reference_price, 0, ',', ' ') }}</td>
                                <td class="whitespace-nowrap">{{ optional($m->price_date)->format('d/m/Y') ?? '—' }}</td>
                                <td class="num whitespace-nowrap">{{ $m->warranty_duration_months ?? '—' }} mois / {{ $m->warranty_km !== null ? number_format($m->warranty_km, 0, ',', ' ') : '—' }} km</td>
                                <td class="num">{{ $m->delivery_lead_weeks ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </section>
        @endforeach
    </div>
@endif
@endsection
